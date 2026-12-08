<?php

namespace Database\Seeders;

use App\Enums\KbArticleStatus;
use App\Models\Category;
use App\Models\KbArticle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Demo knowledge base (PRD §13.3): 15 short, realistic articles, so the help
 * centre reads well and Phase 6's semantic search has real text to match.
 * 12 published, 2 drafts, 1 archived. Called by DemoSeeder.
 */
class KbArticleSeeder extends Seeder
{
    /**
     * @param  Collection<int, User>  $authors
     */
    public function run(Collection $authors): void
    {
        $categories = Category::pluck('id', 'slug');

        foreach (self::articles() as $i => [$category, $status, $title, $tags, $body]) {
            // Spread over the last two months, so "Updated" dates differ.
            $written = Carbon::now()->subDays(60 - $i * 3)->setTime(10, 0);

            (new KbArticle)->forceFill([
                'author_id' => $authors->random()->id,
                'category_id' => $categories[$category],
                'title' => $title,
                'slug' => Str::slug($title),
                'body' => trim($body),
                'tags' => $tags,
                'status' => $status,
                'published_at' => $status === KbArticleStatus::Draft ? null : $written,
                'created_at' => $written,
                'updated_at' => $written,
            ])->save();
        }
    }

    /**
     * @return list<array{0: string, 1: KbArticleStatus, 2: string, 3: list<string>, 4: string}>
     */
    private static function articles(): array
    {
        $published = KbArticleStatus::Published;

        return [
            ['account', $published, 'How to reset your password', ['password', 'login'], <<<'MD'
If you have forgotten your password, you can set a new one in a couple of minutes.

1. Go to the **Log in** page and choose **Forgot your password?**
2. Enter the email address you signed up with.
3. Open the email we send you and click **Reset password**. The link works for 60 minutes.
4. Choose a new password of at least 8 characters.

## The email didn't arrive

- Check your spam or junk folder.
- Make sure you used the same address you registered with.
- Wait a few minutes before asking for another link; each new link cancels the previous one.

If you still can't get in, open a ticket and choose the **Account** category.
MD],
            ['account', $published, 'Changing the email address on your account', ['email', 'profile'], <<<'MD'
You can change your sign-in email at any time from your profile.

1. Open the menu in the bottom-left corner and choose **Profile**.
2. Enter the new address and select **Save**.
3. We send a verification link to the new address. Until you click it, some features stay locked.

Your tickets, history and notifications move with you; nothing is lost when the address changes.

> Tip: if you no longer have access to your old address, sign in first and change it straight away, so password-reset emails reach you.
MD],
            ['account', $published, 'Setting up two-factor authentication', ['security', '2fa', 'login'], <<<'MD'
Two-factor authentication (2FA) asks for a one-time code from your phone as well as your password, so a stolen password alone is not enough to sign in.

## Turning it on

1. Go to **Account → Security**.
2. Choose **Enable two-factor authentication** and confirm your password.
3. Scan the QR code with an authenticator app such as Google Authenticator, Microsoft Authenticator or 1Password.
4. Enter the six-digit code the app shows.

## Recovery codes

After setup you will see a list of recovery codes. Store them somewhere safe: each one lets you sign in once if you lose your phone.
MD],
            ['billing', $published, 'Understanding your invoice', ['invoice', 'payments'], <<<'MD'
Each invoice lists what you were charged for and why.

| Line | What it means |
| --- | --- |
| Plan | Your monthly or yearly subscription |
| Extra seats | Users added beyond your plan's limit, charged pro rata |
| Tax | VAT or sales tax for your billing country |

Invoices are issued on the same day each billing period. You can download past invoices as PDF from **Billing → Invoices**.

If a charge looks wrong, open a ticket in the **Billing** category and include the invoice number.
MD],
            ['billing', $published, 'Updating your payment method', ['payments', 'card'], <<<'MD'
To change the card we charge:

1. Go to **Billing → Payment method**.
2. Choose **Replace card** and enter the new details.
3. Your bank may ask you to confirm with a code or in its app.

The new card is used from the next invoice. If a payment has already failed, we retry it automatically within 24 hours of the update.

We never see or store your full card number; payments are handled by our payment provider.
MD],
            ['billing', $published, 'Requesting a refund', ['refund', 'payments'], <<<'MD'
We offer a full refund within **14 days** of a new subscription or renewal if the service did not work for you.

To ask for one, open a ticket in the **Billing** category with:

- the invoice number,
- the reason for the refund (it helps us improve).

Refunds go back to the original payment method and usually appear within 5–10 business days, depending on your bank.

Partial months after the 14-day window are not refunded, but you can cancel at any time to stop future charges.
MD],
            ['billing', $published, 'Changing or cancelling your plan', ['plan', 'subscription', 'cancel'], <<<'MD'
You can move between plans whenever you like from **Billing → Plan**.

- **Upgrading** takes effect immediately. You pay the difference for the rest of the billing period.
- **Downgrading** takes effect at the next renewal, so you keep what you paid for until then.
- **Cancelling** stops the next renewal. Your account stays active until the end of the current period, and your data is kept for 30 days after that in case you change your mind.
MD],
            ['technical', $published, 'Fixing "Too many login attempts"', ['login', 'error'], <<<'MD'
After several wrong passwords in a row we pause sign-in for that account for a short time. This protects you from people guessing your password.

## What to do

- Wait **one minute** and try again.
- Check that Caps Lock is off and that you are using the right email address.
- If you are not sure of your password, [reset it](/help/how-to-reset-your-password) instead of guessing.

If you see this message even though you haven't tried to sign in, someone else may be trying your account. Reset your password and turn on two-factor authentication.
MD],
            ['technical', $published, 'Supported browsers and system requirements', ['browser', 'requirements'], <<<'MD'
The app runs in any up-to-date browser. We test on the latest two versions of:

- Google Chrome
- Mozilla Firefox
- Microsoft Edge
- Apple Safari (macOS and iOS)

JavaScript and cookies must be enabled. Internet Explorer is not supported.

For the best experience use a screen at least 1280 pixels wide; on smaller screens the menu collapses into the ☰ button.
MD],
            ['technical', $published, 'Clearing your browser cache and cookies', ['browser', 'troubleshooting'], <<<'MD'
Many display problems, such as pages not updating, buttons that do nothing or being signed out repeatedly, go away after clearing the cache.

- **Chrome / Edge:** press `Ctrl + Shift + Delete` (`Cmd + Shift + Delete` on Mac), choose *Cached images and files* and *Cookies*, then **Clear data**.
- **Firefox:** press `Ctrl + Shift + Delete`, tick *Cache* and *Cookies*, then **OK**.
- **Safari:** open *Settings → Privacy → Manage Website Data* and remove our site.

You will need to sign in again afterwards.
MD],
            ['technical', $published, 'Exporting your data', ['export', 'data', 'csv'], <<<'MD'
You can download a copy of your data at any time.

1. Go to **Settings → Data export**.
2. Pick what to include and the date range.
3. Select **Start export**. Large exports run in the background, and we email you a download link when it is ready.

Exports are CSV files that open in Excel, Google Sheets or Numbers. The download link expires after 7 days.
MD],
            ['feature-request', $published, 'How we handle feature requests', ['feedback', 'roadmap'], <<<'MD'
We read every feature request. To send one, open a ticket in the **Feature request** category and tell us:

- what you are trying to do,
- how you do it today,
- why the current way is hard.

Describing the problem, rather than a specific solution, helps us find the best fix for everyone.

The product team reviews requests every two weeks. We can't promise a date for any feature, but we will update your ticket if the request is planned or released.
MD],
            ['technical', KbArticleStatus::Draft, 'Using the mobile app', ['mobile', 'ios', 'android'], <<<'MD'
The mobile app is available for iOS and Android. Sign in with the same email and password as on the web.

Notifications for ticket replies can be turned on or off under **Settings → Notifications** in the app.

(Draft: screenshots to follow once the new release is out.)
MD],
            ['billing', KbArticleStatus::Draft, 'Adding seats for your team', ['team', 'seats', 'plan'], <<<'MD'
Each plan includes a number of user seats. To add more, go to **Billing → Seats** and choose how many you need. New seats are charged pro rata for the rest of the billing period.

(Draft: confirm the seat limits for each plan with the billing team.)
MD],
            ['other', KbArticleStatus::Archived, 'Retirement of the version 1 API', ['api', 'developers'], <<<'MD'
Version 1 of our API was switched off on 1 June. All integrations must use version 2, which supports the same features with better rate limits.

See the developer documentation for the migration guide.
MD],
        ];
    }
}
