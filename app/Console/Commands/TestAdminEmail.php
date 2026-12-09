<?php

namespace App\Console\Commands;

use App\Mail\AdminAlertMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestAdminEmail extends Command
{
    protected $signature = 'email:test {email?}';
    protected $description = 'Test admin email alert (bypasses shell_exec)';

    public function handle(): int
    {
        $email = $this->argument('email') ?: config('swiftsub.admin_email') ?: env('ADMIN_EMAIL') ?: 'abdullahimuhideen66@gmail.com';

        $this->info("Sending test email to: {$email}");
        $this->info("From: ".config('mail.from.address')." (".config('mail.from.name').")");
        $this->info("Mailer: ".config('mail.default')." Host: ".config('mail.mailers.smtp.host'));

        try {
            Mail::to($email)->send(new AdminAlertMail(
                subjectLine: 'SwiftSub Test - Email Alerts Working',
                alertMessage: "Hello Admin,\n\nThis is a test email from SwiftSub auto-funding system.\n\nIf you receive this, your email alerts are working correctly.\n\nTest Details:\nProvider: TEST-PROVIDER\nAmount: 10000 NGN\nAccount: 1234567890 (GTBank)\nReference: TEST-".strtoupper(uniqid())."\nTime: ".now()->format('Y-m-d H:i:s')."\n\nYou will receive real alerts when vendor balance is low.\n\nBest regards,\nSwiftSub System",
                context: [
                    'test' => 'yes',
                    'time' => now()->toDateTimeString(),
                ]
            ));

            $this->info("Email sent to {$email} - check inbox AND spam folder!");
            $this->info("If still 550 spam error, fix in cPanel -> Email Deliverability -> add SPF/DKIM for your domain");
            return 0;
        } catch (\Throwable $e) {
            $this->error("Failed: ".$e->getMessage());
            $this->line("");
            $this->line("FIX for 550 high-probability spam:");
            $this->line("1. In cPanel, go to Email Deliverability -> Manage for swiftsubvtu.com.ng -> Fix SPF/DKIM");
            $this->line("2. In .env, set MAIL_FROM_ADDRESS to noreply@swiftsubvtu.com.ng (not gmail)");
            $this->line("3. Ensure MAIL_FROM_ADDRESS domain matches your hosting domain");
            $this->line("4. Try sending to a non-Gmail address first to confirm mail works");
            return 1;
        }
    }
}
