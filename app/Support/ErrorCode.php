<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Foutcode per verzoek, bv. TF-DB-7F3A9C: "TF", de soort fout en een unieke sleutel. Staat op de foutpagina en in
 * het serverlogboek ("error_code" in de context van de logregel), zodat een gemelde fout direct terug te vinden is.
 * De soort maakt zonder logboek al duidelijk waar het zit; de sleutel is uniek per keer.
 */
class ErrorCode
{
    /** Soorten (ook beschreven in het kennisitem over foutcodes). */
    public const CATEGORIES = [
        'DB' => 'Database: een opdracht aan de database mislukte (bv. ontbrekende kolom, dubbele waarde, verbinding).',
        'MAIL' => 'E-mail: versturen of ophalen via de mailserver mislukte.',
        'EXT' => 'Externe koppeling: een andere dienst (bv. Microsoft, SSO, Proxmox) gaf geen of een fout antwoord.',
        'FILE' => 'Bestanden: een bijlage of bestand kon niet worden gelezen of opgeslagen.',
        'AUTH' => 'Inloggen of rechten: niet ingelogd, sessie verlopen of geen recht op deze kaart/actie.',
        'NF' => 'Niet gevonden: de kaart of pagina bestaat niet (meer).',
        'VAL' => 'Invoer: de ingevulde gegevens zijn niet geldig.',
        'RATE' => 'Te veel verzoeken: even wachten en opnieuw proberen.',
        'DOWN' => 'Niet beschikbaar: onderhoud of de omgeving is gepauzeerd.',
        'HTTP' => 'Verzoek niet mogelijk: de actie kan op deze manier niet (bv. verkeerde methode of verlopen link).',
        'APP' => 'Programmafout: een onverwachte fout in TicketFox zelf.',
    ];

    /** Code voor deze fout (eenmalig per verzoek; daarna steeds dezelfde). */
    public static function for(Throwable $e): string
    {
        $request = request();
        if (! $request->attributes->has('error_code')) {
            $request->attributes->set('error_code', 'TF-'.self::category($e).'-'.strtoupper(bin2hex(random_bytes(3))));
        }

        return (string) $request->attributes->get('error_code');
    }

    /** Code van dit verzoek (zonder bekende fout: soort APP). */
    public static function current(): string
    {
        $request = request();
        if (! $request->attributes->has('error_code')) {
            $request->attributes->set('error_code', 'TF-APP-'.strtoupper(bin2hex(random_bytes(3))));
        }

        return (string) $request->attributes->get('error_code');
    }

    public static function category(Throwable $e): string
    {
        $chain = [];
        for ($x = $e; $x; $x = $x->getPrevious()) {
            $chain[] = $x;
        }
        foreach ($chain as $x) {
            $cat = match (true) {
                $x instanceof QueryException, $x instanceof PDOException => 'DB',
                $x instanceof TransportExceptionInterface => 'MAIL',
                $x instanceof ConnectionException, $x instanceof RequestException => 'EXT',
                $x instanceof FilesystemException => 'FILE',
                $x instanceof AuthenticationException, $x instanceof AuthorizationException, $x instanceof TokenMismatchException => 'AUTH',
                $x instanceof ModelNotFoundException => 'NF',
                $x instanceof ValidationException => 'VAL',
                default => null,
            };
            if ($cat) {
                return $cat;
            }
        }
        if ($e instanceof HttpExceptionInterface) {
            return match ($e->getStatusCode()) {
                401, 403, 419 => 'AUTH',
                404, 410 => 'NF',
                422 => 'VAL',
                429 => 'RATE',
                503 => 'DOWN',
                default => $e->getStatusCode() >= 500 ? 'APP' : 'HTTP',
            };
        }

        return 'APP';
    }

    /**
     * Toelichting voor de foutpagina, alleen als die voor mensen geschreven is (bv. abort(403, 'Je hebt geen rechten …')).
     * Technische standaardteksten van het framework ("No query results for model …", "The GET method is not supported …")
     * tonen we niet; de foutcode staat er al.
     */
    public static function userMessage(Throwable $e): ?string
    {
        $m = trim((string) $e->getMessage());
        if ($m === '' || $e->getPrevious() instanceof ModelNotFoundException
            || preg_match('/^(No query results for model|The \w+ method is not supported|The route .* could not be found|Not Found$|Method Not Allowed$|Unauthenticated\.?$|This action is unauthorized\.?$|Too Many Attempts\.?$|Service Unavailable$)/i', $m)) {
            return null;
        }

        return $m;
    }

    /** Korte technische omschrijving voor behandelaars: soort fout en melding (ingekort). */
    public static function detail(Throwable $e): string
    {
        return class_basename($e).': '.Str::limit(self::anonymize(trim(preg_replace('/\s+/', ' ', $e->getMessage()) ?? '')), 300);
    }

    /** Eerste plek in de eigen code (app/, routes/, …), relatief: bv. app/Resources/ContractResource.php:338 */
    public static function location(Throwable $e): ?string
    {
        $frames = [['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()];
        foreach ($frames as $f) {
            if (isset($f['file']) && ! str_contains($f['file'], '/vendor/') && str_starts_with($f['file'], base_path())) {
                return str_replace(base_path().'/', '', $f['file']).':'.($f['line'] ?? '?');
            }
        }

        return null;
    }

    /**
     * Zonder persoonsgegevens, zodat de foutgegevens veilig te kopiëren en te melden zijn: e-mailadressen, waarden
     * tussen aanhalingstekens (bv. in een databasefout) en lange nummers weg; de verbindingsgegevens van de database
     * ook. Het volledige bericht staat in het serverlogboek.
     */
    public static function anonymize(string $text): string
    {
        $text = (string) preg_replace('/\s*\(Connection: .*$/s', '', $text);
        $text = (string) preg_replace('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', '[e-mail]', $text);
        $text = (string) preg_replace("/'(?:[^'\\\\]|\\\\.){1,200}'/", "'…'", $text);
        $text = (string) preg_replace('/\b\d{7,}\b/', '[nummer]', $text);

        return $text;
    }
}
