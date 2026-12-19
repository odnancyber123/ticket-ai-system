<?php

namespace Database\Seeders;

use App\Enums\AnalysisSource;
use App\Enums\SentimentLabel;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\TicketAnalysis;
use App\Models\TicketAuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@ticketai.test'],
            [
                'name' => 'Admin TicketAI',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::ADMIN,
            ]
        );

        $agent = User::updateOrCreate(
            ['email' => 'agent@ticketai.test'],
            [
                'name' => 'CS Agent Siti',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::AGENT,
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@ticketai.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::CUSTOMER,
            ]
        );

        $customerTwo = User::updateOrCreate(
            ['email' => 'ani@ticketai.test'],
            [
                'name' => 'Ani Wijaya',
                'password' => Hash::make('Password123!'),
                'role' => UserRole::CUSTOMER,
            ]
        );

        $samples = [
            [
                'user' => $customer,
                'category' => TicketCategory::BILLING,
                'subject' => 'Saldo terpotong dua kali saat checkout VA',
                'message' => 'Saya sudah membayar lewat transfer virtual account namun status pesanan masih belum dibayar dan saldo terpotong dua kali.',
                'priority' => TicketPriority::CRITICAL,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.9420,
                'keywords' => ['saldo terpotong', 'dua kali', 'belum dibayar'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 360,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::ACCOUNT,
                'subject' => 'Akun diretas dan email pemulihan diubah paksa',
                'message' => 'Ada login mencurigakan dari perangkat asing lalu email pemulihan akun saya diubah sehingga saya terkunci di luar.',
                'priority' => TicketPriority::CRITICAL,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.9185,
                'keywords' => ['diretas', 'terkunci', 'perangkat asing'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 320,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::BILLING,
                'subject' => 'Penipuan tagihan fiktif muncul di riwayat kartu',
                'message' => 'Tiba-tiba muncul tagihan transaksi yang tidak pernah saya buat. Mohon blokir dan kembalikan dana saya segera.',
                'priority' => TicketPriority::CRITICAL,
                'status' => TicketStatus::IN_PROGRESS,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.8950,
                'keywords' => ['penipuan', 'tagihan', 'blokir'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 290,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::PRODUCT_QUALITY,
                'subject' => 'Produk elektronik menyetrum dan bau hangus',
                'message' => 'Saat adaptor dicolokkan perangkat langsung berbau hangus dan menimbulkan sengatan listrik sangat berbahaya.',
                'priority' => TicketPriority::CRITICAL,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.8810,
                'keywords' => ['berbahaya', 'hangus', 'menyetrum'],
                'source' => AnalysisSource::FALLBACK_RULE,
                'needs_recheck' => true,
                'assigned_to' => null,
                'minutes_ago' => 250,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::TECHNICAL,
                'subject' => 'Server error 500 setiap kali mengirim formulir checkout',
                'message' => 'Sudah tiga kali mengisi data pembayaran namun selalu muncul server error 500 dan transaksi gagal diproses.',
                'priority' => TicketPriority::HIGH,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.7840,
                'keywords' => ['server error', 'transaksi gagal', 'error 500'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 220,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::DELIVERY,
                'subject' => 'Paket hilang di gudang transit ekspedisi',
                'message' => 'Sudah lewat enam hari dari estimasi pengiriman dan status resi tidak bergerak sama sekali sangat mengecewakan.',
                'priority' => TicketPriority::HIGH,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.7610,
                'keywords' => ['paket hilang', 'mengecewakan', 'terlambat'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 200,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::BILLING,
                'subject' => 'Refund pembatalan pesanan belum masuk rekening',
                'message' => 'Pesanan sudah dibatalkan sejak minggu lalu tetapi pengembalian dana belum masuk ke rekening bank saya.',
                'priority' => TicketPriority::HIGH,
                'status' => TicketStatus::IN_PROGRESS,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.7350,
                'keywords' => ['refund', 'belum masuk', 'dibatalkan'],
                'source' => AnalysisSource::FALLBACK_RULE,
                'needs_recheck' => true,
                'assigned_to' => $agent->id,
                'minutes_ago' => 180,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::PRODUCT_QUALITY,
                'subject' => 'Layar produk retak dan cacat saat unboxing',
                'message' => 'Barang baru saja dibuka dari dus namun layar sudah pecah di sudut kanan atas padahal kemasan luar tampak biasa.',
                'priority' => TicketPriority::HIGH,
                'status' => TicketStatus::ESCALATED,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.7120,
                'keywords' => ['retak', 'cacat', 'pecah'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 160,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::TECHNICAL,
                'subject' => 'Halaman pencarian terasa lambat saat jam sibuk',
                'message' => 'Tadi siang fitur pencarian produk agak lambat dan kadang menampilkan hasil kurang relevan mohon dicek.',
                'priority' => TicketPriority::MEDIUM,
                'status' => TicketStatus::OPEN,
                'sentiment' => SentimentLabel::NEGATIVE,
                'prob' => 0.5420,
                'keywords' => ['lambat', 'kurang relevan'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 140,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::DELIVERY,
                'subject' => 'Kurir datang sedikit melewati slot jam antar',
                'message' => 'Paket akhirnya sampai dengan selamat namun pengantaran terlambat dua jam dari jadwal yang dipilih.',
                'priority' => TicketPriority::MEDIUM,
                'status' => TicketStatus::OPEN,
                'sentiment' => SentimentLabel::NEUTRAL,
                'prob' => 0.4680,
                'keywords' => ['terlambat'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 120,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::GENERAL,
                'subject' => 'Antrean live chat cukup lama saat akhir pekan',
                'message' => 'Saya sempat menunggu sekitar lima belas menit sebelum terhubung dengan agen namun akhirnya terbantu.',
                'priority' => TicketPriority::MEDIUM,
                'status' => TicketStatus::RESOLVED,
                'sentiment' => SentimentLabel::NEUTRAL,
                'prob' => 0.4310,
                'keywords' => ['antrean', 'lama'],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 100,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::ACCOUNT,
                'subject' => 'Tanya cara mengaktifkan autentikasi dua faktor',
                'message' => 'Halo tim, saya ingin meningkatkan keamanan akun dengan 2FA. Di menu mana pengaturannya dapat diaktifkan?',
                'priority' => TicketPriority::LOW,
                'status' => TicketStatus::OPEN,
                'sentiment' => SentimentLabel::POSITIVE,
                'prob' => 0.1450,
                'keywords' => [],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 80,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::BILLING,
                'subject' => 'Permintaan informasi faktur pajak perusahaan',
                'message' => 'Mohon informasi dokumen apa saja yang perlu kami unggah untuk penerbitan faktur pajak bulanan instansi.',
                'priority' => TicketPriority::LOW,
                'status' => TicketStatus::OPEN,
                'sentiment' => SentimentLabel::POSITIVE,
                'prob' => 0.1120,
                'keywords' => [],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => null,
                'minutes_ago' => 60,
            ],
            [
                'user' => $customerTwo,
                'category' => TicketCategory::DELIVERY,
                'subject' => 'Terima kasih pengiriman sangat cepat dan rapi',
                'message' => 'Barang sampai sehari lebih awal dengan kemasan bubble wrap tebal dan kondisi produk sangat baik.',
                'priority' => TicketPriority::LOW,
                'status' => TicketStatus::RESOLVED,
                'sentiment' => SentimentLabel::POSITIVE,
                'prob' => 0.0640,
                'keywords' => [],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $agent->id,
                'minutes_ago' => 40,
            ],
            [
                'user' => $customer,
                'category' => TicketCategory::GENERAL,
                'subject' => 'Apresiasi untuk respon cepat tim CS hari ini',
                'message' => 'Pelayanan sangat ramah, informatif, dan membantu menyelesaikan pertanyaan pesanan korporat kami dengan cepat.',
                'priority' => TicketPriority::LOW,
                'status' => TicketStatus::CLOSED,
                'sentiment' => SentimentLabel::POSITIVE,
                'prob' => 0.0520,
                'keywords' => [],
                'source' => AnalysisSource::ML_MODEL,
                'needs_recheck' => false,
                'assigned_to' => $admin->id,
                'minutes_ago' => 20,
            ],
        ];

        foreach ($samples as $index => $item) {
            $createdAt = now()->subMinutes($item['minutes_ago']);
            $ticketCode = sprintf('TKT-%s-%06d', $createdAt->format('Ymd'), $index + 1);

            if (Ticket::where('ticket_code', $ticketCode)->exists()) {
                continue;
            }

            $ticket = Ticket::create([
                'ticket_code' => $ticketCode,
                'idempotency_key' => (string) Str::uuid(),
                'user_id' => $item['user']->id,
                'assigned_to' => $item['assigned_to'],
                'category' => $item['category'],
                'subject' => $item['subject'],
                'message' => $item['message'],
                'status' => $item['status'],
                'priority' => $item['priority'],
                'priority_rank' => $item['priority']->rank(),
                'sentiment' => $item['sentiment'],
                'negative_probability' => $item['prob'],
                'is_manually_overridden' => false,
                'needs_ai_recheck' => $item['needs_recheck'],
                'lock_version' => 1,
                'analyzed_at' => $createdAt->copy()->addSeconds(3),
                'resolved_at' => in_array($item['status'], [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)
                    ? $createdAt->copy()->addMinutes(15)
                    : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addSeconds(3),
            ]);

            TicketAnalysis::create([
                'ticket_id' => $ticket->id,
                'source' => $item['source'],
                'sentiment' => $item['sentiment'],
                'negative_probability' => $item['prob'],
                'assigned_priority' => $item['priority'],
                'urgency_keywords' => $item['keywords'],
                'model_version' => $item['source'] === AnalysisSource::FALLBACK_RULE
                    ? config('ai.fallback_model_version', 'fallback-keyword-v1')
                    : config('ai.prediction_cache.default_version', 'tfidf-logreg-v1.0.0'),
                'latency_ms' => $item['source'] === AnalysisSource::FALLBACK_RULE ? 2 : 14,
                'notes' => $item['source'] === AnalysisSource::FALLBACK_RULE
                    ? 'Fallback keyword scorer dijalankan saat layanan AI tidak tersedia.'
                    : null,
                'created_at' => $createdAt->copy()->addSeconds(3),
            ]);

            TicketAuditLog::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $item['user']->id,
                'action' => 'created',
                'old_values' => null,
                'new_values' => [
                    'status' => TicketStatus::PENDING_AI->value,
                    'priority' => TicketPriority::LOW->value,
                    'category' => $item['category']->value,
                ],
                'reason' => 'Tiket dibuat oleh pelanggan.',
                'created_at' => $createdAt,
            ]);

            TicketAuditLog::create([
                'ticket_id' => $ticket->id,
                'actor_id' => null,
                'action' => $item['source'] === AnalysisSource::FALLBACK_RULE ? 'fallback_analyzed' : 'ai_analyzed',
                'old_values' => [
                    'status' => TicketStatus::PENDING_AI->value,
                    'priority' => TicketPriority::LOW->value,
                ],
                'new_values' => [
                    'status' => $item['status']->value,
                    'priority' => $item['priority']->value,
                    'sentiment' => $item['sentiment']->value,
                    'negative_probability' => $item['prob'],
                ],
                'reason' => $item['source'] === AnalysisSource::FALLBACK_RULE
                    ? 'Klasifikasi otomatis via Fallback Rule.'
                    : 'Klasifikasi otomatis via ML Model.',
                'created_at' => $createdAt->copy()->addSeconds(3),
            ]);
        }
    }
}
