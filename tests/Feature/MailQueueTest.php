<?php

namespace Tests\Feature;

use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_processes_only_committed_mail_without_external_delivery(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database.connection' => 'sqlite', 'mail.default' => 'array']);
        $transport = Mail::mailer('array')->getSymfonyTransport();
        DB::beginTransaction();
        EmailService::sendEmail('qa@example.test', 'Discard', 'A');
        $this->assertDatabaseCount('jobs', 0);
        DB::rollBack();
        $this->assertDatabaseCount('jobs', 0);
        DB::transaction(fn () => EmailService::sendEmail('qa@example.test', 'Confirmed', 'B'));
        $this->assertDatabaseCount('jobs', 1);
        $this->assertCount(0, $transport->messages());
        $this->artisan('queue:work database --once --sleep=0')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertCount(1, $transport->messages());
        $this->assertSame('Confirmed', $transport->messages()->first()->getOriginalMessage()->getSubject());
    }
}
