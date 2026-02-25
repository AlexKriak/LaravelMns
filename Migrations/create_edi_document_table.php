<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edi_documents', function (Blueprint $table) {
            $table->id();

            // Основные идентификаторы
            $table->string('document_id')->unique();        // UUID
            $table->string('document_number');
            $table->string('unp', 9);
            $table->string('imns_code', 3)->default('104');

            // Содержимое документа
            $table->json('items');                          // массив позиций
            $table->text('xml_content');                    // полный XML
            $table->text('signature')->nullable();          // base64-подпись

            // Ответ от МНС
            $table->json('response_json')->nullable();      // полный ответ
            $table->unsignedInteger('record_id')->nullable();

            // Статус обработки
            $table->enum('status', [
                'pending',
                'processing',
                'sent',
                'success',
                'error',
                'failed'
            ])->default('pending');

            // Защита от дублей
            $table->timestamp('processing_started_at')->nullable();

            // Индексы для производительности
            $table->index(['status', 'created_at']);
            $table->index('document_number');
            $table->index('unp');
            $table->index('record_id');

            // Автоматические временные метки
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edi_documents');
    }
};