<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Codigos QR en SVG.
 *
 * Antes se usaba simplesoftwareio/simple-qrcode, que su autor dejo abandonado.
 * Este envoltorio llama directo a bacon/bacon-qr-code (el mismo motor que aquel
 * tenia por debajo), que es el que se mantenemos a cargo.
 */
final class Qr
{
    /**
     * @param  int  $tamano  lado del cuadrado en pixeles (aproximado)
     * @param  int  $margen  modulos de silencio alrededor del codigo
     */
    public static function svg(string $contenido, int $tamano = 250, int $margen = 0): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($tamano, $margen),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($contenido);
    }
}
