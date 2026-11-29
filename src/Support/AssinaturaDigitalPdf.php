<?php

namespace iEducar\Packages\BuritiTransporteEscolar\Support;

use Throwable;

/**
 * Encaminha PDFs do transporte escolar ao LibreSign (autoridade central).
 */
final class AssinaturaDigitalPdf
{
    public static function ativo(): bool
    {
        if (! class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)) {
            return false;
        }

        try {
            return app(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)->disponivel();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  list<string|array{nome?:string,cargo?:string}>  $assinaturas
     * @param  array<string,mixed>  $meta
     * @return array<string,mixed>|null
     */
    public static function aposEmitir(
        string $titulo,
        string $pdfBinary,
        array $assinaturas,
        array $meta = [],
        string $fileName = 'transporte.pdf',
    ): ?array {
        if (! self::ativo() || $pdfBinary === '' || ! str_starts_with($pdfBinary, '%PDF')) {
            return null;
        }

        $lista = [];
        foreach ($assinaturas as $a) {
            if (is_string($a)) {
                $cargo = trim($a);
                if ($cargo === '') {
                    continue;
                }
                $lista[] = ['nome' => $cargo, 'cargo' => $cargo];
                continue;
            }
            if (! is_array($a)) {
                continue;
            }
            $nome = trim((string) ($a['nome'] ?? $a['displayName'] ?? ''));
            $cargo = trim((string) ($a['cargo'] ?? $a['papel'] ?? 'Signatário'));
            if ($nome === '' && $cargo === '') {
                continue;
            }
            $lista[] = [
                'nome' => $nome !== '' ? $nome : $cargo,
                'cargo' => $cargo !== '' ? $cargo : 'Signatário',
            ];
        }

        if ($lista === []) {
            return null;
        }

        $auth = \Illuminate\Support\Facades\Auth::user();
        $login = $auth?->login ?? null;
        $userId = $auth?->getAuthIdentifier() ? (int) $auth->getAuthIdentifier() : null;
        $lista = array_map(static function (array $a) use ($login, $userId): array {
            if (empty($a['login']) && $login) {
                $a['login'] = $login;
            }
            if (empty($a['user_id']) && $userId) {
                $a['user_id'] = $userId;
            }

            return $a;
        }, $lista);

        try {
            return app(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)
                ->tentarSolicitarDeDocumento(
                    $titulo !== '' ? $titulo : 'Documento — Transporte escolar',
                    $pdfBinary,
                    $lista,
                    array_merge([
                        'modulo_origem' => 'transporte-escolar',
                        'origem' => 'transporte_pdf',
                    ], $meta),
                    $fileName,
                );
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
