<!DOCTYPE html>
<html>
<head>
    <title>Cetak QR Code Tamu</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;1,600&family=Plus+Jakarta+Sans:wght@400;600;800&display=swap');

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            margin: 0; 
            padding: 20px;
            background-color: #f3f4f6;
        }
        
        .grid-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px; /* Spasi antar kartu */
            max-width: 210mm; /* A4 width */
            margin: 0 auto;
        }

        .card-wrapper {
            position: relative;
            background: white;
            padding: 15px;
            border: 1px dashed #9ca3af;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            page-break-inside: avoid; /* Prevent break inside a card */
        }

        .wedding-title {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #1f2937;
            margin-bottom: 3px;
        }
        
        .bride-groom {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: bold;
            color: #047857; /* Emerald-700 */
            margin-bottom: 15px;
            font-style: italic;
        }

        .qr-wrapper {
            background: white;
            padding: 8px;
            display: inline-block;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            margin-bottom: 12px;
        }

        .qr-img { 
            width: 140px; 
            height: 140px; 
            display: block;
        }

        .guest-intro {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .name { 
            font-size: 17px; 
            font-weight: 800; 
            text-transform: uppercase; 
            color: #111827;
            margin-bottom: 5px;
            padding: 0 10px;
        }

        .vip-badge {
            display: inline-block;
            background-color: #d97706;
            color: white;
            font-size: 10px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 999px;
            margin-bottom: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.2);
            vertical-align: middle;
            margin-left: 5px;
        }

        .pax { 
            font-size: 11px; 
            font-weight: 600;
            color: #059669;
            background: #d1fae5;
            padding: 3px 10px;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 15px;
        }

        .instruction {
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            margin-top: auto;
            text-transform: uppercase;
        }

        .page-break { page-break-after: always; }
        
        @media print {
            body { 
                background-color: white; 
                padding: 0;
            }
            .card-wrapper {
                box-shadow: none;
                border: 1px dashed #d1d5db;
                padding: 20px 10px;
            }
            .grid-container {
                gap: 5px; /* Minimal gap for printing */
                padding: 10px;
            }
        }
    </style>
</head>
<body onload="window.print()">
    @php
        $chunks = $guests->chunk(9); // 3x3 per page
    @endphp

    @foreach($chunks as $chunk)
        <div class="grid-container">
            @foreach($chunk as $guest)
                <div class="card-wrapper">
                    <div class="wedding-title">The Wedding of</div>
                    <div class="bride-groom">{{ Auth::user()->name }}</div>
                    
                    <div class="qr-wrapper">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data={{ urlencode($guest->name) }}" class="qr-img">
                    </div>

                    <div class="guest-intro">Kepada Yang Terhormat<br>Bapak/Ibu/Saudara/i:</div>
                    <div class="name">
                        {{ $guest->name }}
                        @if($guest->is_vip)
                            <span class="vip-badge">VIP</span>
                        @endif
                    </div>
                    
                    <div class="pax">{{ $guest->pax }} Orang / {{ $guest->souvenir_quota ?? $guest->pax }} Souvenir</div>
                    
                    <div class="instruction">
                        Harap bawa kartu ini atau tunjukkan saat check-in di lokasi acara
                    </div>
                </div>
            @endforeach
        </div>
        
        @if(!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>