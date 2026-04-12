<?php

namespace App\Services;

use Throwable;
use App\Models\Order;
use App\Models\Membership;
use App\Models\PortalUser;
use App\Mail\BookOrderConfirmationMail;
use App\Models\PaymentIntent;
use App\Models\TicketPurchase;
use App\Services\Admin\AdminDocumentService;
use Illuminate\Support\Facades\Mail;
use App\Support\PortalProfileDefaults;
use App\Mail\EventTicketConfirmationMail;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly CurrencyService $currencyService,
        private readonly OtpService $otpService,
        private readonly AdminDocumentService $adminDocumentService,
    ) {
    }

    public function createPendingBookOrder(array $book, array $format, array $payload): array
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase($payload);
        $unitPrice = $this->currencyService->convertUsdToCurrency((float) $format['base_price_usd'], $payload['currency']);
        $quantity = (int) $payload['quantity'];
        $total = round($unitPrice * $quantity, 2);

        $order = Order::create([
            'reference' => $this->makeReference('ZG'),
            'portal_user_id' => $portalUser->id,
            'product_id' => $book['id'] ?? null,
            'product_variant_id' => $format['id'] ?? null,
            'buyer_type' => $payload['buyerType'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'organization_name' => ($payload['organizationName'] ?? null) ?: null,
            'product_slug' => $book['slug'],
            'product_title' => $book['title'],
            'format' => $format['type'],
            'quantity' => $quantity,
            'currency' => $payload['currency'],
            'unit_price' => $unitPrice,
            'total' => $total,
            'status' => 'Received',
            'timeline' => $this->orderTimeline($format['type']),
            'current_step' => 0,
            'payment_status' => 'Pending',
            'payment_method' => $payload['paymentMethod'],
            'download_ready' => false,
            'download_path' => $format['type'] === 'digital'
                ? "downloads/books/{$book['slug']}.pdf"
                : null,
        ]);

        $paymentIntent = PaymentIntent::create([
            'reference' => $this->makeReference('LEN'),
            'purchase_type' => 'book-order',
            'purchase_id' => $order->id,
            'buyer_type' => $payload['buyerType'],
            'email' => $payload['email'],
            'currency' => $payload['currency'],
            'amount' => $total,
            'payment_method' => $payload['paymentMethod'],
            'status' => 'Pending',
            'lenco_payload' => [
                'productSlug' => $book['slug'],
                'formatType' => $format['type'],
                'quantity' => $quantity,
            ],
            'return_path' => $payload['returnPath'],
        ]);

        return compact('order', 'paymentIntent', 'unitPrice', 'total');
    }

    public function createCashOnDeliveryBookOrder(array $book, array $format, array $payload): Order
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase($payload);
        $unitPrice = $this->currencyService->convertUsdToCurrency((float) $format['base_price_usd'], $payload['currency']);
        $quantity = (int) $payload['quantity'];
        $order = Order::create([
            'reference' => $this->makeReference('ZG'),
            'portal_user_id' => $portalUser->id,
            'product_id' => $book['id'] ?? null,
            'product_variant_id' => $format['id'] ?? null,
            'buyer_type' => $payload['buyerType'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'organization_name' => ($payload['organizationName'] ?? null) ?: null,
            'product_slug' => $book['slug'],
            'product_title' => $book['title'],
            'format' => $format['type'],
            'quantity' => $quantity,
            'currency' => $payload['currency'],
            'unit_price' => $unitPrice,
            'total' => round($unitPrice * $quantity, 2),
            'status' => 'Received',
            'timeline' => $this->orderTimeline($format['type']),
            'current_step' => 0,
            'payment_status' => 'Pending on Delivery',
            'payment_method' => 'cash-on-delivery',
            'download_ready' => false,
            'download_path' => null,
        ]);

        $this->otpService->issueChallenge($portalUser);
        $this->sendBookOrderConfirmation($portalUser, $order);

        return $order;
    }

    public function createPendingTicketPurchase(array $event, array $ticketType, array $payload): array
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase($payload);
        $unitPrice = array_key_exists('resolved_price', $ticketType)
            ? round((float) $ticketType['resolved_price'], 2)
            : $this->currencyService->convertUsdToCurrency((float) $ticketType['base_price_usd'], $payload['currency']);
        $quantity = (int) $payload['quantity'];
        $total = round($unitPrice * $quantity, 2);

        $ticketPurchase = TicketPurchase::create([
            'reference' => $this->makeReference('ZT'),
            'portal_user_id' => $portalUser->id,
            'event_id' => $event['id'] ?? null,
            'event_ticket_type_id' => $ticketType['catalog_ticket_type_id'] ?? null,
            'event_ticket_round_id' => $ticketType['pricing_round_id'] ?? null,
            'buyer_type' => $payload['buyerType'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'organization_name' => ($payload['organizationName'] ?? null) ?: null,
            'event_slug' => $event['slug'],
            'event_title' => $event['title'],
            'date_label' => $event['date_label'],
            'time_label' => $event['time_label'],
            'location_label' => $event['location_label'],
            'ticket_type_id' => $ticketType['id'],
            'ticket_type_label' => $ticketType['label'],
            'pricing_round_key' => data_get($ticketType, 'pricing_round_key'),
            'pricing_round_label' => data_get($ticketType, 'pricing_round_label'),
            'ticket_holder_name' => $payload['ticketHolderName'] ?? $payload['email'],
            'buyer_name' => $payload['customerName'] ?? $payload['email'],
            'quantity' => $quantity,
            'currency' => $payload['currency'],
            'unit_price' => $unitPrice,
            'total' => $total,
            'status' => 'Pending',
        ]);

        $paymentIntent = PaymentIntent::create([
            'reference' => $this->makeReference('LEN'),
            'purchase_type' => 'event-ticket',
            'purchase_id' => $ticketPurchase->id,
            'buyer_type' => $payload['buyerType'],
            'email' => $payload['email'],
            'currency' => $payload['currency'],
            'amount' => $total,
            'payment_method' => $payload['paymentMethod'],
            'status' => 'Pending',
            'lenco_payload' => [
                'eventSlug' => $event['slug'],
                'ticketTypeId' => $ticketType['id'],
                'pricingRoundKey' => data_get($ticketType, 'pricing_round_key'),
                'pricingRoundLabel' => data_get($ticketType, 'pricing_round_label'),
                'quantity' => $quantity,
            ],
            'return_path' => $payload['returnPath'],
        ]);

        return compact('ticketPurchase', 'paymentIntent', 'unitPrice', 'total');
    }

    public function createPendingMasterclassRegistration(array $payload): array
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase([
            ...$payload,
            'buyerType' => 'individual',
        ]);
        $quantity = (int) $payload['quantity'];
        $unitPrice = $this->masterclassAmount();
        $total = round($unitPrice * $quantity, 2);
        $masterclass = (string) $payload['masterclass'];

        $ticketPurchase = TicketPurchase::create([
            'reference' => $this->makeReference('ZT'),
            'portal_user_id' => $portalUser->id,
            'buyer_type' => 'individual',
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'organization_name' => null,
            'event_slug' => Str::slug($masterclass) ?: 'mgi-masterclass',
            'event_title' => $masterclass,
            'date_label' => 'To be confirmed',
            'time_label' => 'To be confirmed',
            'location_label' => 'MGI training venue / to be confirmed',
            'ticket_type_id' => 'masterclass',
            'ticket_type_label' => 'Masterclass Registration',
            'ticket_holder_name' => $payload['name'],
            'buyer_name' => $payload['name'],
            'quantity' => $quantity,
            'currency' => 'ZMW',
            'unit_price' => $unitPrice,
            'total' => $total,
            'status' => 'Pending',
            'source' => 'website',
            'admin_notes' => $payload['notes'] ?? null,
        ]);

        $paymentIntent = PaymentIntent::create([
            'reference' => $this->makeReference('LEN'),
            'purchase_type' => 'masterclass',
            'purchase_id' => $ticketPurchase->id,
            'buyer_type' => 'individual',
            'email' => $payload['email'],
            'currency' => 'ZMW',
            'amount' => $total,
            'payment_method' => $payload['paymentMethod'],
            'status' => 'Pending',
            'lenco_payload' => [
                'masterclass' => $masterclass,
                'quantity' => $quantity,
                'source' => 'website',
            ],
            'return_path' => $payload['returnPath'],
        ]);

        return compact('ticketPurchase', 'paymentIntent', 'unitPrice', 'total');
    }

    public function createManualMasterclassRegistration(array $payload): TicketPurchase
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase([
            ...$payload,
            'buyerType' => 'individual',
        ]);
        $quantity = (int) $payload['quantity'];
        $masterclass = (string) $payload['masterclass'];

        return TicketPurchase::create([
            'reference' => $this->makeReference('ZT'),
            'portal_user_id' => $portalUser->id,
            'buyer_type' => 'individual',
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'organization_name' => null,
            'event_slug' => Str::slug($masterclass) ?: 'mgi-masterclass',
            'event_title' => $masterclass,
            'date_label' => 'To be confirmed',
            'time_label' => 'To be confirmed',
            'location_label' => 'MGI training venue / to be confirmed',
            'ticket_type_id' => 'masterclass',
            'ticket_type_label' => 'Masterclass Registration',
            'ticket_holder_name' => $payload['name'],
            'buyer_name' => $payload['name'],
            'quantity' => $quantity,
            'currency' => 'ZMW',
            'unit_price' => $this->masterclassAmount(),
            'total' => round($this->masterclassAmount() * $quantity, 2),
            'status' => 'Pending',
            'source' => 'manual_request',
            'admin_notes' => $payload['notes'] ?? 'Manual/physical payment request from public website.',
        ]);
    }

    public function createPendingMembership(array $payload): array
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase([
            ...$payload,
            'buyerType' => 'individual',
            'organizationName' => null,
        ]);

        $membership = Membership::create([
            'reference' => $this->makeReference('MBR'),
            'portal_user_id' => $portalUser->id,
            'name' => $payload['name'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'program_interest' => ($payload['programInterest'] ?? null) ?: null,
            'currency' => 'ZMW',
            'amount' => $this->membershipAmount(),
            'payment_status' => 'Pending',
            'payment_method' => $payload['paymentMethod'],
            'source' => 'website',
            'notes' => $payload['notes'] ?? null,
        ]);

        $paymentIntent = PaymentIntent::create([
            'reference' => $this->makeReference('LEN'),
            'purchase_type' => 'membership',
            'purchase_id' => $membership->id,
            'buyer_type' => 'individual',
            'email' => $payload['email'],
            'currency' => 'ZMW',
            'amount' => $this->membershipAmount(),
            'payment_method' => $payload['paymentMethod'],
            'status' => 'Pending',
            'lenco_payload' => [
                'membershipReference' => $membership->reference,
                'programInterest' => $membership->program_interest,
                'source' => 'website',
            ],
            'return_path' => $payload['returnPath'],
        ]);

        return compact('membership', 'paymentIntent');
    }

    public function createManualMembership(array $payload): Membership
    {
        $portalUser = $this->findOrCreatePortalUserForPurchase([
            ...$payload,
            'buyerType' => 'individual',
            'organizationName' => null,
        ]);

        return Membership::create([
            'reference' => $this->makeReference('MBR'),
            'portal_user_id' => $portalUser->id,
            'name' => $payload['name'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'program_interest' => ($payload['programInterest'] ?? null) ?: null,
            'currency' => 'ZMW',
            'amount' => $this->membershipAmount(),
            'payment_status' => 'Pending Manual Confirmation',
            'payment_method' => 'physical',
            'source' => 'manual_request',
            'notes' => $payload['notes'] ?? 'Manual/physical payment request from public website.',
        ]);
    }

    public function finalizePaymentIntent(PaymentIntent $paymentIntent): array
    {
        if ($paymentIntent->purchase_type === 'book-order') {
            $order = Order::query()->findOrFail($paymentIntent->purchase_id);
            $timeline = $order->timeline ?: $this->orderTimeline($order->format);
            $isDigital = $order->format === 'digital';
            $shouldIssueOtp = $order->payment_status !== 'Paid';

            $order->forceFill([
                'payment_status' => 'Paid',
                'status' => $isDigital ? 'Ready to Download' : 'Confirmed',
                'current_step' => $isDigital ? max(count($timeline) - 1, 0) : min(1, max(count($timeline) - 1, 0)),
                'download_ready' => $isDigital,
            ])->save();

            if ($shouldIssueOtp) {
                $portalUser = $order->portalUser ?: PortalUser::query()->find($order->portal_user_id);
                if ($portalUser) {
                    $this->otpService->issueChallenge($portalUser);
                    $this->sendBookOrderConfirmation($portalUser, $order);
                }
            }

            return ['purchaseType' => 'book-order', 'purchase' => $order];
        }

        if ($paymentIntent->purchase_type === 'membership') {
            $membership = Membership::query()->findOrFail($paymentIntent->purchase_id);
            $membership->forceFill([
                'payment_status' => 'Paid',
                'starts_at' => $membership->starts_at ?: now(),
                'expires_at' => $membership->expires_at ?: now()->addYear(),
            ])->save();

            return ['purchaseType' => 'membership', 'purchase' => $membership];
        }

        $ticketPurchase = TicketPurchase::query()->findOrFail($paymentIntent->purchase_id);
        $shouldIssueOtp = $ticketPurchase->status !== 'Ticket Ready';
        $ticketPurchase->forceFill([
            'status' => 'Ticket Ready',
            'ticket_code' => $ticketPurchase->ticket_code ?: $this->makeReference('PASS'),
            'pass_path' => $ticketPurchase->pass_path ?: "passes/tickets/{$ticketPurchase->reference}.pdf",
            'qr_path' => $ticketPurchase->qr_path ?: "passes/tickets/{$ticketPurchase->reference}.svg",
        ])->save();

        if ($shouldIssueOtp) {
            $portalUser = $ticketPurchase->portalUser ?: PortalUser::query()->find($ticketPurchase->portal_user_id);
            if ($portalUser) {
                $this->otpService->issueChallenge($portalUser);
                $this->sendEventTicketConfirmation($portalUser, $ticketPurchase);
            }
        }

        return ['purchaseType' => 'event-ticket', 'purchase' => $ticketPurchase];
    }

    private function orderTimeline(string $formatType): array
    {
        return $formatType === 'digital'
            ? ['Received', 'Confirmed', 'Preparing', 'Ready to Download']
            : ['Received', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
    }

    private function membershipAmount(): float
    {
        return round((float) config('mgi_pricing.membership.amount'), 2);
    }

    private function masterclassAmount(): float
    {
        return round((float) config('mgi_pricing.masterclass.amount'), 2);
    }

    private function findOrCreatePortalUserForPurchase(array $payload): PortalUser
    {
        $email = strtolower(trim((string) $payload['email']));
        $buyerType = (string) $payload['buyerType'];
        $organizationName = $this->normalizeOptionalString($payload['organizationName'] ?? null);
        $phone = trim((string) ($payload['phone'] ?? ''));
        $portalUser = PortalUser::query()
            ->where('email', $email)
            ->first();

        if ($portalUser) {
            return $portalUser;
        }

        $role = in_array($buyerType, ['corporate', 'wholesale'], true)
            ? $buyerType
            : 'individual';
        $defaults = PortalProfileDefaults::forRole($role);
        $hasGroupAccess = in_array($buyerType, ['corporate', 'wholesale'], true);

        return PortalUser::query()->create([
            'role' => $role,
            'portal_mode' => $hasGroupAccess ? 'group' : 'individual',
            'group_type' => $hasGroupAccess ? $buyerType : null,
            'has_individual_access' => $buyerType === 'individual',
            'has_group_access' => $hasGroupAccess,
            'name' => $this->defaultPortalName($email, $buyerType, $organizationName),
            'email' => $email,
            'phone' => $phone !== '' ? $phone : 'Pending update',
            'organization_name' => $organizationName,
            'headline' => $defaults['headline'],
            'notes' => $defaults['notes'],
        ]);
    }

    private function defaultPortalName(string $email, string $buyerType, ?string $organizationName): string
    {
        if ($organizationName && in_array($buyerType, ['corporate', 'wholesale'], true)) {
            return $organizationName;
        }

        $localPart = Str::before($email, '@');
        $normalized = preg_replace('/[._-]+/', ' ', $localPart) ?: 'Portal User';

        return Str::title(trim($normalized));
    }

    private function normalizeOptionalString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }

    private function makeReference(string $prefix): string
    {
        return $prefix.'-'.Str::upper(Str::random(8));
    }

    private function sendBookOrderConfirmation(PortalUser $portalUser, Order $order): void
    {
        try {
            Mail::to($portalUser->email)->send(new BookOrderConfirmationMail($portalUser, $order));
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function sendEventTicketConfirmation(PortalUser $portalUser, TicketPurchase $ticketPurchase): void
    {
        try {
            $attachment = null;

            try {
                $attachment = $this->adminDocumentService->ticketPassAttachment($ticketPurchase);
                $ticketPurchase = $ticketPurchase->fresh();
            } catch (Throwable $error) {
                report($error);
            }

            Mail::to($portalUser->email)->send(new EventTicketConfirmationMail(
                $portalUser,
                $ticketPurchase,
                $attachment['binary'] ?? null,
                $attachment['filename'] ?? null,
            ));
        } catch (Throwable $error) {
            report($error);
        }
    }
}
