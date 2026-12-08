# ShopFlow: Advanced Laravel പഠന Guide

Laravel 13, PHP 8.3. Order Management API. 7 advanced concepts ഒരൊറ്റ flow-ൽ.

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed     # customer, admin tokens print ചെയ്യും
php artisan serve                    # terminal 1
php artisan queue:work               # terminal 2 (ഇതില്ലാതെ email പോകില്ല)
php artisan test                     # 19 tests
```

Email `storage/logs/laravel.log`-ൽ കാണാം (`MAIL_MAILER=log`).

## Web UI (ഇവിടെ നിന്ന് തുടങ്ങുക)

Browser-ൽ `http://127.0.0.1:8000` തുറക്കുക. Login: `customer@example.com` / `password` (admin: `admin@example.com`).

| Page | എന്ത് പഠിക്കാം |
|---|---|
| `/shop` | Order ഇടുക. അതിനുശേഷം **Flow Inspector** കാണാം: container resolve, ഓരോ SQL, BEGIN, COMMIT, event, queue-ൽ കയറിയ jobs, ഈ ക്രമത്തിൽ. Payment "Card declined" തിരഞ്ഞെടുത്താൽ ROLLBACK കാണാം. |
| `/orders`, `/orders/{id}` | Repository, Policy (മറ്റൊരാളുടെ id ഇട്ടാൽ 403), `@can` ഉപയോഗിച്ച് cancel button |
| `/learn` | Live container bindings, listeners, `jobs` table, failed jobs, **dd() Lab** (10 experiments: എവിടെ dd() ഇടണം, എന്ത് കാണും) |

Flow Inspector എങ്ങനെ പ്രവർത്തിക്കുന്നു എന്ന് `app/Http/Middleware/TraceFlow.php`-ൽ വായിക്കുക. Domain code തൊടാതെ framework hooks (`afterResolving`, `DB::listen`, `Event::listen`) മാത്രം ഉപയോഗിക്കുന്നു. അതുതന്നെ ഒരു advanced പാഠമാണ്.

Web controllers (`app/Http/Controllers/Web`) API ഉപയോഗിക്കുന്ന അതേ `OrderService` ആണ് ഉപയോഗിക്കുന്നത്. Service layer-ന്റെ പ്രയോജനം ഇതാണ്: ഒരു logic, രണ്ട് interface.

## Request flow

```
POST /api/orders
  StoreOrderRequest      validation (price ചോദിക്കുന്നില്ല)
  OrderController@store  thin controller
  OrderService::place    DB transaction:
     - products lockForUpdate (race condition തടയാൻ)
     - price DB-യിൽ നിന്ന്, stock check
     - PaymentGateway->charge   (Container inject ചെയ്തത്)
     - OrderRepository->create
     - stock decrement
     - OrderPlaced::dispatch    (commit കഴിഞ്ഞേ പോകൂ)
  OrderResource          JSON (cents -> "49.99")

OrderPlaced
  -> QueueOrderConfirmation  -> SendOrderConfirmation job (queue) -> Mail
  -> NotifyLowStock          (queued listener)
```

## ഏത് concept ഏത് file-ൽ

| # | Concept | File | വായിക്കുമ്പോൾ ശ്രദ്ധിക്കേണ്ടത് |
|---|---|---|---|
| 1 | Service Container | `app/Providers/AppServiceProvider.php`, `app/Contracts/PaymentGateway.php`, `app/Services/Payments/*` | `bind` vs `singleton`; config വഴി driver മാറ്റൽ; tests-ൽ `$this->app->instance()` |
| 2 | Repository | `app/Repositories/*` | Interface + Eloquent implementation; eager loading |
| 3 | Service Layer | `app/Services/OrderService.php` | Transaction, lockForUpdate, trust boundary (price) |
| 4 | Events / Listeners | `app/Events/OrderPlaced.php`, `app/Listeners/*` | `ShouldDispatchAfterCommit`; auto-discovery |
| 5 | Jobs / Queues | `app/Jobs/SendOrderConfirmation.php` | `$tries`, `$backoff`, `ShouldBeUnique`, `failed()`, lazy-loading fix |
| 6 | Policies | `app/Policies/OrderPolicy.php` | `before()` admin bypass, പക്ഷേ `cancel`-ന് ഇല്ല (എന്തുകൊണ്ട് എന്ന് comment വായിക്കുക) |
| 7 | API Resources | `app/Http/Resources/*` | `whenLoaded`, `when` (admin-ന് മാത്രം field), status code 201 |
| + | Exception mapping | `bootstrap/app.php` | Payment fail -> 402, stock കുറവ് -> 422 |
| + | Tests | `tests/Feature/OrderFlowTest.php` | `Event::fake`, `Queue::fake`, `Mail::fake`, `Sanctum::actingAs` |

## ആദ്യ guide-ൽ നിന്ന് മാറ്റിയ ഒരു കാര്യം (പ്രധാനം)

ആദ്യത്തെ guide-ൽ stock കുറയ്ക്കൽ ഒരു `ReduceStock` listener-ൽ ആയിരുന്നു. Real code-ൽ അത് തെറ്റാണ്:

- Event commit കഴിഞ്ഞാണ് പോകുന്നത്. അതായത്, stock check-നും decrement-നും ഇടയിൽ മറ്റൊരു request അതേ stock വാങ്ങാൻ സാധ്യതയുണ്ട് (oversell).
- Listener fail ആയാൽ order ഉണ്ട്, പക്ഷേ stock കുറഞ്ഞിട്ടില്ല.

**Rule:** Data consistency-ക്ക് ആവശ്യമുള്ളത് (stock) transaction-ന് ഉള്ളിൽ ചെയ്യുക. Side effects (email, notification, analytics) events-ൽ ചെയ്യുക. Interview-ൽ ഇത് പറഞ്ഞാൽ നല്ല impression കിട്ടും.

## അറിഞ്ഞുകൊണ്ട് വെച്ചിട്ടുള്ള weak point

`OrderService::place`-ൽ payment API call DB transaction-ന് ഉള്ളിലാണ്. Stripe 5 sec എടുത്താൽ ആ 5 sec മുഴുവൻ product rows lock ആയിരിക്കും. Production pattern ഇതാണ്:

1. Transaction: stock reserve ചെയ്യുക, `pending` order ഉണ്ടാക്കുക, commit ചെയ്യുക
2. Charge ചെയ്യുക
3. Success ആയാൽ `paid` ആക്കുക; fail ആയാൽ stock തിരികെ കൊടുത്ത് `failed` ആക്കുക

ഇതാണ് Exercise 3.

## Exercises (ഈ ക്രമത്തിൽ ചെയ്യുക)

1. **Container:** `PaymentGateway`-ൽ `refund(string $txnId)` ചേർക്കുക. `OrderService::cancel`-ൽ വിളിക്കുക. Test എഴുതുക.
2. **Real Stripe:** `composer require stripe/stripe-php`, `StripeGateway` പൂർത്തിയാക്കുക, test mode key ഉപയോഗിക്കുക.
3. **Pending -> Paid flow:** മുകളിൽ പറഞ്ഞ weak point പരിഹരിക്കുക.
4. **Notification:** `NotifyLowStock`-ൽ Log-ന് പകരം admin-ന് `Notification` (mail + database channel) അയക്കുക.
5. **Job batching:** `php artisan orders:invoices {date}` എന്ന command ഉണ്ടാക്കുക. ആ ദിവസത്തെ എല്ലാ orders-ന്റെയും PDF invoice `Bus::batch()` ഉപയോഗിച്ച് ഉണ്ടാക്കുക.
6. **Redis + Horizon:** `QUEUE_CONNECTION=redis`, `composer require laravel/horizon`, dashboard-ൽ failed jobs കാണുക.
7. **Idempotency:** `Idempotency-Key` header ഉപയോഗിച്ച് ഒരേ request രണ്ട് തവണ വന്നാൽ രണ്ട് order ഉണ്ടാകുന്നത് തടയുക. Payments-ൽ AU interviews-ൽ ചോദിക്കുന്ന വിഷയമാണ്.
8. **Docker + CI:** Laravel Sail, GitHub Actions-ൽ `php artisan test`.

## Interview-ൽ ഈ project explain ചെയ്യേണ്ട രീതി (2 മിനിറ്റ്)

"Order API ആണ്. Controller-ൽ logic ഇല്ല; validation FormRequest-ലും, authorization Policy-ലും, business logic Service-ലും ആണ്. Payment gateway interface വഴിയാണ് ഉപയോഗിക്കുന്നത്. Container binding മാറ്റിയാൽ Stripe-ൽ നിന്ന് മറ്റൊരു provider-ലേക്ക് മാറാം, tests-ൽ Fake ഉപയോഗിക്കുന്നു. Stock consistency-ക്ക് row locks ഉപയോഗിക്കുന്നു. Email പോലുള്ള side effects after-commit events വഴി queued jobs ആയി പോകുന്നു, retry, backoff എന്നിവയോടൊപ്പം. Known trade-off: payment call transaction-ന് ഉള്ളിലാണ്, അതിന്റെ fix ഇങ്ങനെയാണ്..."

അവസാനത്തെ trade-off വാചകം പറയാൻ മറക്കരുത്. Senior-ഉം mid-level-ഉം തമ്മിലുള്ള വ്യത്യാസം അതാണ്.
