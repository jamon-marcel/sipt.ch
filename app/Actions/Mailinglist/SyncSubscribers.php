<?php
namespace App\Actions\Mailinglist;
use App\Models\Mailinglist;
use App\Models\MailinglistSubscriber;
use App\Models\Student;
use App\Models\Tutor;

/**
 * Makes the subscribers of a list with a source (all students, all tutors)
 * match the currently active people of that source.
 *
 * - Active people are confirmed subscribers, even if they were removed
 *   before (the subscription page removes all subscriptions of an address,
 *   so a removed row is no reliable opt-out for these lists).
 * - Everyone else on the list is set to unconfirmed, so they get no mailing.
 *   Rows are kept because queued and sent mailings refer to them.
 */
class SyncSubscribers
{
  public function execute(Mailinglist $mailinglist, $dryRun = FALSE)
  {
    $emails = $this->emails($mailinglist);
    $result = ['added' => 0, 'activated' => 0, 'deactivated' => 0, 'active' => 0];

    if ($emails === NULL)
    {
      return $result;
    }

    $result['active'] = count($emails);

    $subscribers = MailinglistSubscriber::withTrashed()
      ->where('mailinglist_id', $mailinglist->id)
      ->get()
      ->keyBy(function ($s) {
        return $this->normalize($s->email);
      });

    foreach($emails as $email)
    {
      $subscriber = $subscribers->get($email);

      if (!$subscriber)
      {
        if (!$dryRun)
        {
          MailinglistSubscriber::create([
            'id' => \Str::uuid(),
            'mailinglist_id' => $mailinglist->id,
            'email' => $email,
            'hash' => md5($email),
            'is_confirmed' => 1,
          ]);
        }
        $result['added']++;
        continue;
      }

      if ($subscriber->trashed() || !$subscriber->is_confirmed)
      {
        if (!$dryRun)
        {
          $subscriber->deleted_at = NULL;
          $subscriber->is_confirmed = 1;
          $subscriber->hash = $subscriber->hash ?: md5($subscriber->email);
          $subscriber->save();
        }
        $result['activated']++;
      }
    }

    foreach($subscribers as $email => $subscriber)
    {
      if (isset($emails[$email]) || !$subscriber->is_confirmed)
      {
        continue;
      }

      if (!$dryRun)
      {
        $subscriber->is_confirmed = 0;
        $subscriber->save();
      }
      $result['deactivated']++;
    }

    return $result;
  }

  /**
   * Unique, valid addresses of the active people of the list's source,
   * or NULL if the list has no source.
   */
  protected function emails(Mailinglist $mailinglist)
  {
    if ($mailinglist->source == Mailinglist::SOURCE_STUDENTS)
    {
      // Students "Aktiv?" in the administration
      $people = Student::where('is_active', 1)->whereHas('user')->with('user')->get();
    }
    else if ($mailinglist->source == Mailinglist::SOURCE_TUTORS)
    {
      // Tutors "Aktiv?" in the administration
      $people = Tutor::where('is_published', 1)->whereHas('user')->with('user')->get();
    }
    else
    {
      return NULL;
    }

    $emails = [];
    foreach($people as $p)
    {
      $email = $this->normalize($p->user->email);
      if ($email && filter_var($email, FILTER_VALIDATE_EMAIL))
      {
        $emails[$email] = $email;
      }
    }

    return $emails;
  }

  protected function normalize($email)
  {
    return strtolower(trim((string) $email));
  }
}
