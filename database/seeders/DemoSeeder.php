<?php

namespace Database\Seeders;

use App\Enums\RequestStatus;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Realistic sample data so every screen has something to show. Password for every account: "password". */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $hash = Hash::make('password');

        $make = function (string $name, string $email, string $area, string $phone, string $bio, string $role = 'user') use ($hash) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'password' => $hash,
                'phone' => $phone,
                'neighbourhood' => $area,
                'bio' => $bio,
                'role' => $role,
                'is_suspended' => false,
                'email_verified_at' => now(),
            ])->save();

            return $user;
        };

        $admin = $make('ShareShelf Admin', 'admin@shareshelf.test', 'Head office', '+92 21 1112223', 'Keeping the shelf tidy.', 'admin');
        $maryam = $make('Maryam Javed', 'maryam@shareshelf.test', 'Gulshan-e-Iqbal', '+92 300 1112233', 'Photography and hiking enthusiast. Happy to lend gear to anyone careful with it.');
        $zubia = $make('Zubia Gullamullah', 'zubia@shareshelf.test', 'North Campus', '+92 301 2223344', 'Final-year student with a lot of textbooks I no longer need.');
        $moin = $make('Moin Akhter Abbasi', 'moin@shareshelf.test', 'DHA Phase 2', '+92 302 3334455', 'Weekend DIY person. My toolbox is yours if you bring it back.');
        $asma = $make('Asma Noor', 'asma@shareshelf.test', 'Clifton', '+92 303 4445566', 'I host a lot of dinners and have the equipment to prove it.');

        // Idempotent: only build sample items if this seeder has not already run.
        if (Item::exists()) {
            return;
        }

        $cat = fn (string $slug) => Category::where('slug', $slug)->firstOrFail()->id;

        $catalogue = [
            [$maryam, 'cameras', 'Mirrorless camera with two lenses', 'like_new', 'A 24MP mirrorless camera with a 18-55mm kit lens and a 50mm prime. Includes two batteries, a charger and a padded bag. Please return with a full battery and a clean lens.'],
            [$maryam, 'sports', 'Two-person camping tent', 'good', 'Easy pitch, waterproof, sleeps two comfortably. Pegs and a repair kit are included. Dry it fully before returning.'],
            [$maryam, 'sports', 'Trekking poles (pair)', 'good', 'Adjustable carbon trekking poles with rubber tips. Great for Margalla trails.'],
            [$zubia, 'books', 'Operating Systems textbook (Silberschatz)', 'good', 'Tenth edition with light pencil notes in the first four chapters. Perfect for exam season.'],
            [$zubia, 'books', 'Database System Concepts', 'like_new', 'Seventh edition, practically unmarked. Comes with printed solutions to the odd-numbered problems.'],
            [$zubia, 'electronics', 'Portable HD projector', 'good', 'Bright enough for a dark room. HDMI and USB inputs, a small tripod and a carry case are included. Ideal for presentations and movie nights.'],
            [$zubia, 'games', 'Chess set and travel board games', 'good', 'Wooden chess set plus Ludo, Carrom strikers and a deck of cards, all in one canvas bag.'],
            [$moin, 'tools', 'Cordless drill with bit set', 'good', '18V cordless drill, two batteries, 40-piece bit set. Charger included. Please wipe it down before returning.'],
            [$moin, 'tools', 'Extension ladder (3 m)', 'fair', 'Sturdy aluminium ladder, folds down to fit in a car boot. Some paint marks but perfectly safe.'],
            [$moin, 'garden', 'Lawn mower (electric)', 'good', 'Corded electric mower with a grass box. 30 m extension cable included.'],
            [$moin, 'sports', 'Road bicycle (medium frame)', 'like_new', 'Lightweight road bike, 21 speeds, recently serviced. Helmet and lock included.'],
            [$asma, 'kitchen', 'Stand mixer', 'like_new', 'A 5-litre stand mixer with whisk, dough hook and paddle. Brilliant for baking weekends.'],
            [$asma, 'party', 'Folding tables and chairs (set of 6)', 'good', 'Two folding tables and six chairs for gatherings. Easy to carry, fits in a hatchback.'],
            [$asma, 'party', 'Outdoor string lights (20 m)', 'new', 'Warm white weatherproof string lights with a plug-in power supply. Used once.'],
            [$asma, 'music', 'Acoustic guitar with gig bag', 'good', 'Full-size acoustic guitar, new strings, a tuner and a capo are included.'],
            [$asma, 'kitchen', 'Air fryer (5 L)', 'fair', 'Works great, a little worn on the outside. Basket and tray are dishwasher safe.'],
        ];

        $items = [];
        foreach ($catalogue as $i => [$owner, $slug, $title, $condition, $description]) {
            $item = $owner->items()->create([
                'category_id' => $cat($slug),
                'title' => $title,
                'description' => $description,
                'item_condition' => $condition,
                'is_available' => true,
            ]);
            // Spread creation times so "newest first" looks natural.
            $item->forceFill(['created_at' => now()->subDays(count($catalogue) - $i), 'updated_at' => now()->subDays(count($catalogue) - $i)])->save();
            $items[$title] = $item;
        }

        // One paused item so the "Not available" state is visible.
        $items['Air fryer (5 L)']->update(['is_available' => false]);

        $today = today();
        $request = function (Item $item, User $borrower, int $fromOffset, int $toOffset, RequestStatus $status, ?string $message = null, ?string $response = null) use ($today) {
            $r = new BorrowingRequest([
                'item_id' => $item->id,
                'borrower_id' => $borrower->id,
                'pickup_date' => $today->copy()->addDays($fromOffset)->toDateString(),
                'return_date' => $today->copy()->addDays($toOffset)->toDateString(),
                'message' => $message,
                'status' => $status->value,
                'owner_response' => $response,
            ]);
            $r->approved_at = in_array($status, [RequestStatus::Approved, RequestStatus::Active, RequestStatus::Returned], true) ? now()->subDays(1) : null;
            $r->picked_up_at = in_array($status, [RequestStatus::Active, RequestStatus::Returned], true) ? now()->subDays(1) : null;
            $r->returned_at = $status === RequestStatus::Returned ? now()->subHours(6) : null;
            $r->save();

            return $r;
        };

        // Pending: waiting for the owner
        $request($items['Mirrorless camera with two lenses'], $zubia, 3, 5, RequestStatus::Pending, 'Need it for our department’s open-day photos. I will take good care of it.');
        $request($items['Cordless drill with bit set'], $asma, 2, 3, RequestStatus::Pending, 'Hanging some shelves this weekend.');
        $request($items['Portable HD projector'], $maryam, 6, 7, RequestStatus::Pending, 'Movie night with friends.');

        // Approved: ready to pick up
        $request($items['Two-person camping tent'], $moin, 1, 4, RequestStatus::Approved, 'Camping trip to Hawks Bay.', 'Approved! Pick it up from my gate any evening after 6.');
        $request($items['Stand mixer'], $maryam, 2, 3, RequestStatus::Approved, 'Baking for a birthday.', 'Sure, just message me before you come.');

        // Active: currently out (one is overdue to show that state)
        $request($items['Extension ladder (3 m)'], $asma, -2, 2, RequestStatus::Active, 'Painting the balcony.', 'Please bring it back by Friday.');
        $request($items['Operating Systems textbook (Silberschatz)'], $moin, -9, -1, RequestStatus::Active, 'Revising for finals.', 'No rush, but please return after the exam.');

        // History
        $request($items['Road bicycle (medium frame)'], $zubia, -12, -9, RequestStatus::Returned, 'Weekend ride along Seaview.', 'Enjoy the ride!');
        $request($items['Acoustic guitar with gig bag'], $maryam, -20, -15, RequestStatus::Returned, 'Learning chords for a family event.', 'All good, thanks for returning it so quickly.');
        $request($items['Database System Concepts'], $asma, 4, 8, RequestStatus::Rejected, 'For my exam prep.', 'Sorry, I need it back that week for my own revision.');
        $request($items['Outdoor string lights (20 m)'], $zubia, 5, 6, RequestStatus::Cancelled, 'Plans changed.');

        // Reports so the admin queue is not empty
        Report::create([
            'item_id' => $items['Lawn mower (electric)']->id,
            'reporter_id' => $zubia->id,
            'reason' => 'unsafe',
            'details' => 'The photo shows a frayed cable. Can someone check it is safe to lend?',
            'status' => Report::STATUS_OPEN,
        ]);
        Report::create([
            'item_id' => $items['Folding tables and chairs (set of 6)']->id,
            'reporter_id' => $moin->id,
            'reason' => 'misleading',
            'details' => 'Description says six chairs but the photo only shows four.',
            'status' => Report::STATUS_OPEN,
        ]);
    }
}
