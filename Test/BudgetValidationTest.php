<?php
declare(strict_types=1);

namespace Budgetcontrol\Budget\Test;

use Budgetcontrol\Budget\Controller\Controller as BaseController;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\NullLogger;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Unit tests for the budget payload validation rules used by
 * BudgetController::create() and BudgetController::update().
 *
 * The facade root is wired in setUp with the same Validator factory that
 * bootstrap/app.php builds, so no database or .env file is required.
 */
final class BudgetValidationTest extends TestCase
{
    protected function setUp(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication([
            'log' => new NullLogger(),
            'validator' => new ValidationFactory(
                new Translator(new ArrayLoader(), 'en'),
            ),
        ]);
    }

    /**
     * Exposes the protected Controller::validate() for testing.
     */
    private function validatePayload(array $payload): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/budget')
            ->withParsedBody($payload);

        $controller = new class extends BaseController {
            public function runValidation(ServerRequestInterface $request): void
            {
                $this->validate($request);
            }
        };

        $controller->runValidation($request);
    }

    private function validPayload(): array
    {
        return [
            'name' => 'Groceries',
            'amount' => 250.50,
            'notification' => true,
            'emails' => ['user@example.com'],
            'configuration' => ['period' => 'monthly'],
        ];
    }

    public function testValidPayloadPassesValidation(): void
    {
        $this->validatePayload($this->validPayload());

        $this->assertTrue(true); // reached here only without an exception
    }

    public function testMissingNameFailsValidation(): void
    {
        $payload = $this->validPayload();
        unset($payload['name']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testNonNumericAmountFailsValidation(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = 'not-a-number';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testMissingConfigurationFailsValidation(): void
    {
        $payload = $this->validPayload();
        unset($payload['configuration']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testUnknownPeriodFailsConfigurationValidation(): void
    {
        $payload = $this->validPayload();
        $payload['configuration']['period'] = 'fortnight';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testInvalidNotificationEmailFailsValidation(): void
    {
        $payload = $this->validPayload();
        $payload['emails'] = ['not-an-email'];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testOneShotMissingPeriodDatesFailsValidation(): void
    {
        $payload = $this->validPayload();
        $payload['configuration']['period'] = 'one-shot';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation failed.');
        $this->validatePayload($payload);
    }

    public function testOneShotWithPeriodDatesPassesValidation(): void
    {
        $payload = $this->validPayload();
        $payload['configuration'] = [
            'period' => 'one-shot',
            'period_start' => '2026-01-01T00:00:00+00:00',
            'period_end' => '2026-12-31T23:59:59+00:00',
        ];

        $this->validatePayload($payload);

        $this->assertTrue(true); // reached here only without an exception
    }
}
