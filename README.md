# Shiplico for Symfony

[![CI](https://github.com/Shiplico/shiplico-symfony/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-symfony/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-symfony)](LICENSE)

This bundle gives the client of the [Shiplico PHP SDK](https://github.com/Shiplico/shiplico-sdk-php) to a Symfony application. It covers the two parts of a delivery:

- **At the checkout**: your buyers see the carriers of the shop, with the delay and the price for their address.
- **After the payment**: Shiplico gets the order, checks the address and makes the label.

The bundle also receives the webhooks of Shiplico and turns them into Symfony events.

The API cannot create a label: a person confirms each batch in Shiplico.

## Requirements

- Symfony 7.4 or later
- PHP 8.2 or later
- A Shiplico plan that includes the API: Pro, Business or Scale

## Installation

1. Install the bundle and an HTTP client:

    ```bash
    composer require shiplico/shiplico-symfony symfony/http-client nyholm/psr7
    ```

2. Check that `config/bundles.php` has the bundle:

    ```php
    return [
        // ...
        Shiplico\SymfonyBundle\ShiplicoBundle::class => ['all' => true],
    ];
    ```

3. Create a key under **API keys** in Shiplico. Keep it on your server: it opens the whole shop. Put the key in `.env.local`:

    ```dotenv
    SHIPLICO_KEY=
    ```

## Calls to the API

Ask for the client in a constructor:

```php
use Shiplico\ShiplicoClient;

final readonly class OrderSender
{
    public function __construct(
        private ShiplicoClient $shiplico,
    ) {
    }

    public function send(): void
    {
        $this->shiplico->orders->send('1001', ['reference' => 'CMD-1001']);
    }
}
```

The [SDK](https://github.com/Shiplico/shiplico-sdk-php) describes each call.

### Checkout

The merchant chooses the delivery modes, their countries and their prices under **Delivery modes** in Shiplico. Your checkout shows the ones that go to the buyer. The weight is in grams, and the amounts are in cents.

```php
use Shiplico\SymfonyBundle\DeliveryModes;

#[Route('/checkout/delivery', methods: ['GET'])]
public function delivery(DeliveryModes $modes, Cart $cart): JsonResponse
{
    $offers = [];
    foreach ($modes->all() as $mode) {
        $price = $mode->priceFor($cart->country, $cart->weight, $cart->amount, $cart->postalCode);
        if (null !== $price) {
            $offers[] = ['name' => $mode->name, 'carrier' => $mode->carrierName, 'delay' => $mode->description, 'price' => $price];
        }
    }

    return $this->json($offers);
}
```

`priceFor()` gives `null` when the mode does not go to the country, or when the cart is too heavy. The price is 0 when the goods reach the amount of the free delivery. Show only the modes in the currency of the cart. The price does not include the customs duties of the destination country.

The cache `cache.app` keeps a copy for one day, so the checkout does not wait for the API. When the API does not answer, the checkout keeps the old modes. The bundle reads the modes again when the [webhook](#webhooks) `delivery_modes.updated` arrives.

When the buyer pays, send the `name` of the mode in the field `deliveryMode` of the order: Shiplico then knows the carrier and the service of the label.

### Pickup points

When the buyer chose a service with a pickup point, your page can show the points near their address. The weight is in grams.

```php
#[Route('/pickup-points', methods: ['GET'])]
public function pickupPoints(ShiplicoClient $shiplico, #[MapQueryParameter] string $postalCode): JsonResponse
{
    return $this->json($shiplico->pickupPoints->list([
        'deliveryMode' => 'Pickup point',
        'country' => 'FR',
        'postalCode' => $postalCode,
        'weight' => 1600,
    ]));
}
```

Save the choice of the buyer, then send its `id` and its `network` in the fields `pickupPoint` and `pickupNetwork` of the order. The delivery mode is the one of your shop. A delivery rule in Shiplico must link it to a service with a pickup point.

## Webhooks

1. Import the route in `config/routes/shiplico.yaml`:

    ```yaml
    shiplico:
        resource: '@ShiplicoBundle/config/routes.php'
    ```

2. In Shiplico, open **Webhooks** and add the address `https://<your application>/shiplico/webhook`. Copy the secret into `SHIPLICO_WEBHOOK_SECRET`. Without the secret, every message is refused.

3. Listen to the events. The name is `shiplico.` and the type of the message:

    ```php
    use Shiplico\WebhookEvent;
    use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

    final class TrackingListener
    {
        #[AsEventListener('shiplico.label.created')]
        public function onLabelCreated(WebhookEvent $event): void
        {
            // $event->data['order']['id'], $event->data['trackingNumber']
        }
    }
    ```

The types are `label.created`, `label.refused`, `label.cancelled`, `return.created`, `batch.completed`, `delivery_modes.updated` and `ping`. A listener of the class `WebhookEvent`, without a name, gets all of them.

Shiplico waits 5 seconds for the answer, so put long work in a queue. When a listener fails, the answer is an error and Shiplico sends the message again, for almost six hours. After a success, the cache `cache.app` remembers the message for one day, and a repeat is ignored. Two servers must share this memory.

When `simulated` is `true` in the data, the label is a specimen: do not send its number to the buyer.

To handle the messages in a worker, send `Symfony\Component\RemoteEvent\Messenger\ConsumeRemoteEventMessage` to an async transport of Messenger.

## Configuration

```yaml
# config/packages/shiplico.yaml
shiplico:
    api_key: '%env(SHIPLICO_KEY)%'
    locale: fr # the language of the problems of an order: en or fr
    max_retries: 2
```

Each option is optional.

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
```

### Release

The commits follow [Conventional Commits](https://www.conventionalcommits.org/). To publish a version, merge `main` into `stable`:

```bash
git switch stable
git merge main
git push
```

GitHub runs the tests, chooses the number from the commits, writes the changelog and creates the release. Packagist reads the new version from its tag.

## License

The bundle is available under the [MIT License](LICENSE).
