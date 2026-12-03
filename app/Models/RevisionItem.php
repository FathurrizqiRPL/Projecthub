<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevisionItem extends Model
{
    private const string NOTE_METADATA_PREFIX = 'projecthub-revision-v1:';

    protected $fillable = [
        'task_id',
        'cycle',
        'created_by',
        'note',
        'completion_note',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public static function encodeTitleAndNote(string $title, string $note): string
    {
        return self::NOTE_METADATA_PREFIX.json_encode([
            'title' => $title,
            'note' => $note,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    protected function title(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->decodedTitleAndNote()['title'] ?? null,
        );
    }

    protected function note(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): string => $this->decodedTitleAndNote()['note'] ?? $value ?? '',
        );
    }

    /**
     * @return array{title: string, note: string}|array{}
     */
    private function decodedTitleAndNote(): array
    {
        $storedNote = $this->attributes['note'] ?? null;

        if (! is_string($storedNote) || ! str_starts_with($storedNote, self::NOTE_METADATA_PREFIX)) {
            return [];
        }

        $decoded = json_decode(
            substr($storedNote, strlen(self::NOTE_METADATA_PREFIX)),
            true
        );

        if (! is_array($decoded)
            || ! is_string($decoded['title'] ?? null)
            || ! is_string($decoded['note'] ?? null)) {
            return [];
        }

        return [
            'title' => $decoded['title'],
            'note' => $decoded['note'],
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RevisionAttachment::class);
    }
}
