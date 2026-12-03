<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message sent from the website's contact page. */
class ContactMessage extends Model
{
    /** Topic codes, in the order the form lists them (labels in lang/{xx}/contact.php). */
    public const TOPICS = ['question', 'problem', 'billing', 'schools', 'press', 'other'];

    protected $fillable = ['name', 'email', 'topic', 'message', 'locale', 'ip_address', 'user_agent', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
