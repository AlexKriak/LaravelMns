<?php

namespace App\MnsTraceability\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * Документ отправляемый в МНС
 */
class EdiDocument extends Model
{
    protected $table = 'edi_documents';

    protected $fillable = [
        'document_id',
        'document_number',
        'unp',
        'imns_code',
        'items',
        'xml_content',
        'signature',
        'response_json',
        'record_id',
        'status',
        'processing_started_at'
    ];

    protected $casts = [
        'items' => 'array',
        'response_json' => 'array',
        'processing_started_at' => 'datetime',
    ];

    /**
     * Ожидающие отправки
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending')
            ->whereNull('processing_started_at');
    }

    /**
     * Необходимые повторно обработать
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopeFailedAndRetriable(Builder $query): Builder
    {
        return $query->where('status', 'failed')
            ->where('created_at', '>', now()->subDays(7));
    }
}