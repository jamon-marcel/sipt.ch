<?php
namespace App\Models;
use GoldSpecDigital\LaravelEloquentUUID\Database\Eloquent\Model;

class Mailinglist extends Model
{
  const SOURCE_STUDENTS = 'students';
  const SOURCE_TUTORS = 'tutors';

  protected $fillable = [
    'short_description',
    'description',
    'order',
    'public',
    'footer_text',
    'source'
	];

  public function mailingQueue()
  {
    return $this->belongsToMany(MailingQueue::class, 'mailinglist_mailing_queue');
  }

  public function subscribers()
  {
    return $this->hasMany(MailinglistSubscriber::class);
  }

  public function activeSubscribers()
  {
    return $this->hasMany(MailinglistSubscriber::class)->where('is_confirmed', 1)->whereNull('deleted_at');
  }

  /**
   * Lists whose recipients are synced from active students or tutors
   */
  public function scopeSynced($query)
  {
    return $query->whereNotNull('source');
  }

  public function scopePublic($query)
  {
    return $query->where('public', 1);
  }
}
