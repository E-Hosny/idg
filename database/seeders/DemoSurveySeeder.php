<?php

namespace Database\Seeders;

use App\Models\CustomerSurveyInvitation;
use App\Models\CustomerSurveyResponse;
use App\Models\TestRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Local demo data for the survey general report. Never runs in production.
 * Demo rows are tagged with a "demo-" token prefix and can be removed with:
 *   CustomerSurveyInvitation::where('token', 'like', 'demo-%')->delete();
 */
class DemoSurveySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSurveySeeder skipped in production.');

            return;
        }

        CustomerSurveyInvitation::where('token', 'like', 'demo-%')->delete();

        $customers = [
            ['شركة الذهب الملكي', '0501234567'],
            ['مجوهرات الفرسان', '0559876543'],
            ['Al Noor Jewellery', '0533344556'],
            ['مؤسسة اللؤلؤ الأبيض', '0566677889'],
            ['Diamond House Co.', '0544455667'],
            ['مجوهرات الأصيل', '0577788991'],
            ['Gulf Gems Trading', '0522233445'],
            ['شركة الماسة الذهبية', '0588899001'],
            ['Royal Carat', '0511122334'],
            ['مجوهرات السعد', '0599900112'],
        ];

        $complaints = [
            'تأخر استلام التقرير عن الموعد المحدد بثلاثة أيام.',
            'Report contained a typo in the stone weight.',
            'لم يتم إبلاغي بتأخر الفحص.',
            'Customer service did not respond to my follow-up call.',
            'الشهادة وصلت بدون الشعار الكامل.',
        ];

        $testRequestIds = TestRequest::query()->pluck('id')->all();
        $senderId = User::query()->value('id');

        // Rating profiles: [weights for 1..5] per question to give each a distinct shape.
        $profiles = [
            'service' => [0, 3, 7, 35, 55],
            'delivery' => [3, 9, 20, 38, 30],
            'report' => [0, 2, 8, 30, 60],
        ];

        $total = 48;
        mt_srand(2026);

        for ($i = 0; $i < $total; $i++) {
            // Spread over the last 6 months, slightly improving over time.
            $monthsAgo = (int) floor(($total - 1 - $i) / 8);
            $sentAt = now()->subMonths($monthsAgo)->subDays(mt_rand(0, 24))->setTime(mt_rand(8, 17), mt_rand(0, 59));
            $isOld = $monthsAgo >= 3;

            [$name, $phone] = $customers[$i % count($customers)];
            $answered = $i % 6 !== 5; // ~1 in 6 still pending

            $invitation = CustomerSurveyInvitation::create([
                'token' => 'demo-'.Str::random(40),
                'qoyod_customer_id' => 900000 + ($i % count($customers)),
                'test_request_id' => $testRequestIds ? $testRequestIds[$i % count($testRequestIds)] : null,
                'customer_name' => $name,
                'customer_phone' => $phone,
                'recipient_email' => 'demo'.($i % count($customers)).'@example.com',
                'sent_by' => $senderId,
                'sent_at' => $sentAt,
                'completed_at' => $answered ? $sentAt->copy()->addHours(mt_rand(2, 72)) : null,
            ]);

            if (! $answered) {
                continue;
            }

            $ratings = [];
            foreach ($profiles as $key => $weights) {
                $w = $weights;
                if ($isOld) {
                    // Older surveys skew a bit lower so the trend line shows improvement.
                    $w = [$w[0] + 3, $w[1] + 8, $w[2] + 12, $w[3], max(5, $w[4] - 15)];
                }
                $ratings[$key] = $this->weighted($w);
            }

            $hasComplaint = min($ratings) <= 2 || mt_rand(1, 100) <= 6;
            $created = $invitation->completed_at;

            $response = CustomerSurveyResponse::create([
                'invitation_id' => $invitation->id,
                'language' => preg_match('/\p{Arabic}/u', $name) ? 'ar' : 'en',
                'customer_name' => $name,
                'mobile' => $phone,
                'service_quality_rating' => $ratings['service'],
                'delivery_time_rating' => $ratings['delivery'],
                'report_quality_rating' => $ratings['report'],
                'signer_name' => $name,
                'has_complaint' => $hasComplaint,
                'complaint_details' => $hasComplaint ? $complaints[mt_rand(0, count($complaints) - 1)] : null,
            ]);

            $response->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();
        }

        $this->command?->info('Demo surveys created: '.CustomerSurveyInvitation::where('token', 'like', 'demo-%')->count());
    }

    private function weighted(array $weights): int
    {
        $roll = mt_rand(1, array_sum($weights));
        $acc = 0;
        foreach ($weights as $idx => $w) {
            $acc += $w;
            if ($roll <= $acc) {
                return $idx + 1;
            }
        }

        return 5;
    }
}
