<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Memorandum Analisa Kredit' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('build/assets/logo-icon.png') }}">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Leaflet Map CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        @page {
            size: A4;
            margin: 10mm 10mm 15mm 10mm;

            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: Arial, Helvetica, sans-serif;
                font-size: 8.5px;
                color: #4b5563;
            }

            @bottom-left {
                content: "Memorandum Analisa Kredit - PT BPR Puriseger Sentosa";
                font-family: Arial, Helvetica, sans-serif;
                font-size: 8px;
                color: #9ca3af;
            }
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                font-family: Arial, Helvetica, sans-serif;
                font-size: 11px;
                color: #000;
                background-color: #ffffff !important;
                background: #ffffff !important;
            }

            .leaflet-tile-container img {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                max-width: none !important;
            }

            .leaflet-control-container {
                display: none !important;
            }

            .no-print {
                display: none !important;
            }

            .page-break {
                page-break-after: always;
            }

            thead.print-header {
                display: table-header-group;
            }

            tfoot.print-footer {
                display: none !important;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }

            .content-container {
                box-shadow: none !important;
            }
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000;
            line-height: 1.4;
            background-color: #525659;
        }

        html.is-embedded .standalone-top-bar {
            display: none !important;
        }

        .standalone-top-bar {
            z-index: 100000 !important;
        }

        /* Prevent Leaflet maps, panes, and marker pins from bleeding above fixed top navigation bar */
        .leaflet-container {
            isolation: isolate !important;
            z-index: 1 !important;
        }

        .leaflet-pane {
            z-index: 10 !important;
        }

        .leaflet-top,
        .leaflet-bottom {
            z-index: 20 !important;
        }

        .mpk-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #4b5563;
            /* Gray-600 */
        }

        .mpk-table th,
        .mpk-table td {
            border: 1px solid #4b5563;
            /* Gray-600 */
            padding: 3px 6px;
            vertical-align: top;
        }

        .nested-table td {
            border: none !important;
        }

        .mpk-header-bg {
            background-color: #9ca3af !important;
            /* Tailwind gray-400 */
            font-weight: bold;
        }

        .mpk-subheader-bg {
            background-color: #d1d5db !important;
            /* Tailwind gray-300 */
            font-weight: bold;
        }

        .content-container {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
            padding: 10mm;
            min-height: 297mm;
            box-shadow: none;
            margin-bottom: 24px;
        }

        /* Screen-visible page break indicator */
        @media screen {
            .page-break {
                border-top: 2px dashed #9ca3af;
                margin: 20px 0;
                position: relative;
                height: 0;
            }

            .page-break::after {
                content: ' Batas Halaman ';
                position: absolute;
                top: -10px;
                left: 50%;
                transform: translateX(-50%);
                background: white;
                padding: 0 12px;
                font-size: 10px;
                color: #9ca3af;
                font-style: italic;
            }
        }

        /* DRAFT Watermark */
        .draft-watermark {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 50;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            mix-blend-mode: multiply;
        }

        .draft-watermark-text {
            font-size: 130px;
            font-weight: 900;
            color: rgba(220, 38, 38, 0.12);
            transform: rotate(-35deg);
            white-space: nowrap;
            letter-spacing: 24px;
            text-transform: uppercase;
            user-select: none;
            font-family: Arial, Helvetica, sans-serif;
            border: 8px dashed rgba(220, 38, 38, 0.16);
            padding: 24px 64px;
            border-radius: 20px;
            text-align: center;
            line-height: 1;
        }

        @media print {
            .draft-watermark {
                position: fixed;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                z-index: 50;
                mix-blend-mode: multiply;
            }
        }

        .map-print-tooltip {
            font-size: 9px !important;
            font-weight: bold !important;
            padding: 2px 6px !important;
            background: white !important;
            border: 1px solid #4b5563 !important;
            border-radius: 3px !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;
            white-space: nowrap !important;
            color: #111827 !important;
        }
    </style>
    <script>
        if (window.self !== window.top) {
            document.documentElement.classList.add('is-embedded');

            const notifyScrollBottom = () => {
                try {
                    const scrollY = window.scrollY || (document.documentElement && document.documentElement.scrollTop) || 0;
                    const viewportHeight = window.innerHeight || (document.documentElement && document.documentElement.clientHeight) || 0;
                    const scrollHeight = Math.max(
                        document.body ? document.body.scrollHeight : 0,
                        document.documentElement ? document.documentElement.scrollHeight : 0
                    );
                    // Only notify parent when officer actually scrolled past 200px and reached within 40px of the bottom
                    if (scrollY > 200 && scrollHeight > viewportHeight && (scrollY + viewportHeight >= scrollHeight - 40)) {
                        window.parent.postMessage({ type: 'IFRAME_SCROLLED_TO_BOTTOM' }, '*');
                    }
                } catch (e) {}
            };

            window.addEventListener('scroll', notifyScrollBottom, { passive: true });
        }
    </script>
</head>

<body>
    {{ $slot }}
</body>

</html>
