# Shiplico for Symfony

[![CI](https://github.com/Shiplico/shiplico-symfony/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-symfony/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-symfony)](LICENSE)

This bundle gives the client of the [Shiplico PHP SDK](https://github.com/Shiplico/shiplico-sdk-php) to a Symfony application. It also receives the webhooks of Shiplico and turns them into Symfony events.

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

