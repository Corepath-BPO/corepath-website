import QRCode from 'qrcode';

/**
 * QR artwork for a job posting: a code with the CorePath mark in the middle,
 * and a print-ready poster built around it.
 *
 * Everything is drawn in the browser rather than fetched from a QR service, so
 * posting URLs never leave the page and it works without internet.
 */

const NAVY = '#0b2545';
const GREEN = '#7bc043';
const MUTED = '#4b6074';
const WHITE = '#ffffff';

const LOGO_SRC = '/logo.png';

let logoPromise: Promise<HTMLImageElement> | null = null;

/** Loaded once per page: the poster and the on-screen code share it. */
function loadLogo(): Promise<HTMLImageElement> {
    logoPromise ??= new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Could not load the logo.'));
        image.src = LOGO_SRC;
    });

    return logoPromise;
}

function roundedRect(
    context: CanvasRenderingContext2D,
    x: number,
    y: number,
    width: number,
    height: number,
    radius: number,
): void {
    context.beginPath();
    context.moveTo(x + radius, y);
    context.arcTo(x + width, y, x + width, y + height, radius);
    context.arcTo(x + width, y + height, x, y + height, radius);
    context.arcTo(x, y + height, x, y, radius);
    context.arcTo(x, y, x + width, y, radius);
    context.closePath();
}

/**
 * The code itself, with the logo covering the middle.
 *
 * Error correction is forced to H (30% recoverable) because the logo destroys
 * whatever is beneath it -- at the default M the code would stop scanning. The
 * mark is held to a fifth of the width for the same reason.
 */
export async function renderPostingQr(
    url: string,
    size: number,
): Promise<HTMLCanvasElement> {
    const canvas = document.createElement('canvas');

    await QRCode.toCanvas(canvas, url, {
        width: size,
        margin: 1,
        errorCorrectionLevel: 'H',
        color: { dark: NAVY, light: WHITE },
    });

    const context = canvas.getContext('2d');

    if (!context) {
        return canvas;
    }

    const logo = await loadLogo();
    const box = Math.round(size * 0.2);
    const pad = Math.round(box * 0.14);
    const origin = Math.round((size - box) / 2);

    // A quiet white pad behind the mark: without it the logo sits directly on
    // QR modules and scanners struggle to find the edge of the data region.
    context.fillStyle = WHITE;
    roundedRect(
        context,
        origin - pad,
        origin - pad,
        box + pad * 2,
        box + pad * 2,
        box * 0.18,
    );
    context.fill();

    context.drawImage(logo, origin, origin, box, box);

    return canvas;
}

/**
 * Wraps text to a width and returns the lines, so the caller can centre a
 * block whose height depends on how many lines a title needed.
 */
function wrap(
    context: CanvasRenderingContext2D,
    text: string,
    maxWidth: number,
): string[] {
    const lines: string[] = [];
    let line = '';

    for (const word of text.split(/\s+/)) {
        const candidate = line ? `${line} ${word}` : word;

        if (context.measureText(candidate).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = candidate;
        }
    }

    if (line) {
        lines.push(line);
    }

    return lines;
}

export type PosterDetails = {
    title: string;
    subtitle: string;
    url: string;
    /** The line under the code. Postings leave it as "Scan to apply". */
    cta?: string;
};

/**
 * A poster around the code: brand mark, the role, and the URL in plain text
 * beneath the QR for anyone whose camera will not cooperate.
 *
 * Drawn at 2x and displayed at half that, so it stays sharp in print -- the
 * usual destination is an office wall or a job fair table.
 */
export async function renderPostingPoster(
    details: PosterDetails,
): Promise<string> {
    const scale = 2;
    const width = 1000;
    // Sized to the content: a taller sheet left a band of dead white above the
    // bottom rule. A one-line title comes out a little shorter than a two-line
    // one, which is fine -- the poster is not printed to a fixed page.
    const height = 1250;

    const canvas = document.createElement('canvas');
    canvas.width = width * scale;
    canvas.height = height * scale;

    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('Canvas is unavailable.');
    }

    context.scale(scale, scale);
    context.fillStyle = WHITE;
    context.fillRect(0, 0, width, height);

    context.fillStyle = GREEN;
    context.fillRect(0, 0, width, 14);

    const centre = width / 2;
    context.textAlign = 'center';

    const logo = await loadLogo();
    const logoWidth = 190;
    const logoHeight = (logo.height / logo.width) * logoWidth;
    context.drawImage(logo, centre - logoWidth / 2, 70, logoWidth, logoHeight);

    let y = 70 + logoHeight + 78;

    context.fillStyle = GREEN;
    context.font = 'bold 26px Arial, Helvetica, sans-serif';
    context.fillText('N O W   H I R I N G', centre, y);

    y += 74;
    context.fillStyle = NAVY;
    context.font = 'bold 62px Arial, Helvetica, sans-serif';

    for (const line of wrap(context, details.title, width - 140)) {
        context.fillText(line, centre, y);
        y += 74;
    }

    y += 4;
    context.fillStyle = MUTED;
    context.font = '30px Arial, Helvetica, sans-serif';
    context.fillText(details.subtitle, centre, y);

    const qrSize = 460;
    const qr = await renderPostingQr(details.url, qrSize);
    const qrY = y + 60;
    context.drawImage(qr, centre - qrSize / 2, qrY, qrSize, qrSize);

    let footer = qrY + qrSize + 78;
    context.fillStyle = NAVY;
    context.font = 'bold 40px Arial, Helvetica, sans-serif';
    context.fillText(details.cta ?? 'Scan to apply', centre, footer);

    footer += 46;
    context.fillStyle = MUTED;
    context.font = '25px Arial, Helvetica, sans-serif';
    context.fillText(details.url, centre, footer);

    context.fillStyle = GREEN;
    context.fillRect(0, height - 14, width, 14);

    return canvas.toDataURL('image/png');
}
