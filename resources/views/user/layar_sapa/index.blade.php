<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Sapa - Digital Guestbook</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { margin: 0; overflow: hidden; background-color: #000; }
        .bg-image {
            position: absolute;
            top: 0; left: 0; width: 100vw; height: 100vh;
            object-fit: cover;
            z-index: 1;
            opacity: 0.8;
        }
        .overlay {
            position: absolute;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.7));
            z-index: 2;
        }
        
        .content {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100%;
            text-align: center;
            z-index: 10;
            color: #fff;
            opacity: 0;
            transform: translate(-50%, -50%) translateY(30px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }

        .content.show {
            opacity: 1;
            transform: translate(-50%, -50%) translateY(0);
        }

        .welcome-text { font-size: 2rem; font-weight: 300; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 5px; }
        .guest-name { font-size: 5rem; font-weight: 900; letter-spacing: 3px; text-transform: uppercase; text-shadow: 2px 4px 10px rgba(0,0,0,0.5); }
    </style>
</head>
<body>

    @php
        $photo = Auth::user()->layar_sapa_photo 
            ? asset('uploads/users/' . Auth::user()->layar_sapa_photo) 
            : 'https://images.unsplash.com/photo-1511285560929-80b456fea0bc?q=80&w=2069&auto=format&fit=crop';
    @endphp

    <img src="{{ $photo }}" class="bg-image" alt="Bride and Groom">
    <div class="overlay"></div>

    <div class="content" id="greetingBox">
        <div class="welcome-text">Selamat Datang</div>
        <div class="guest-name" id="guestNameDisplay">-</div>
    </div>

    <script>
        // Use localStorage event listener to sync across tabs
        window.addEventListener('storage', function(e) {
            if (e.key === 'scannedGuestName' && e.newValue) {
                const parts = e.newValue.split('___');
                const guestName = parts[0];
                showGreeting(guestName);
                
                // Clear the localstorage instantly so it can trigger again on the same name
                localStorage.removeItem('scannedGuestName');
            }
        });

        function showGreeting(name) {
            const box = document.getElementById('greetingBox');
            const display = document.getElementById('guestNameDisplay');
            
            // Set name
            if (name.startsWith('[VIP] ')) {
                const cleanName = name.replace('[VIP] ', '');
                display.innerHTML = `<div style="display:flex;flex-direction:column;justify-content:center;align-items:center;gap:15px;">
                    <span style="background-color:#5D4037;color:#FFCDD2;font-size:1.8rem;padding:6px 24px;border-radius:50px;border:2px solid #4E342E;font-weight:900;text-shadow:none;box-shadow:0 4px 6px rgba(0,0,0,0.3);line-height:1;margin-bottom:10px;">VIP</span>
                    <span style="text-align:center;">${cleanName}</span>
                </div>`;
            } else {
                display.textContent = name;
            }
            
            // Show animation
            box.classList.add('show');
            
            // Hide after 6 seconds
            setTimeout(() => {
                box.classList.remove('show');
            }, 6000);
        }
    </script>
</body>
</html>
