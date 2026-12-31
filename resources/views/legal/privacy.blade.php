{{-- Every statement here describes what the code does. Change it when the code changes. --}}
<x-legal.page :$page :$title :$draft>
    <nav aria-label="Language" class="flex gap-4 text-sm font-semibold">
        <a href="#en" hreflang="en" lang="en" class="inline-block py-1">English</a>
        <a href="#ms" hreflang="ms" lang="ms" class="inline-block py-1">Bahasa Malaysia</a>
    </nav>

    <div id="en" lang="en" class="scroll-mt-24 space-y-8">
    <section>
        <h2>Who we are</h2>
        <p>Chess Puzzle Challenge is run by the business below. This policy says what we keep about you, why, and who else receives it.</p>
        <x-legal.business :$draft />
    </section>

    <section>
        <h2>What we keep</h2>
        <ul>
            <li>Account: your name, email address and password. The password is stored hashed, not as you typed it.</li>
            <li>Profile, only if you add it: username, short bio, profile photo and whether your profile is public.</li>
            <li>Shipping address, if you save it on your profile or give it when you request a medal. Each medal request keeps its own copy, with the courier and tracking details.</li>
            <li>Orders and enrollments: what you chose, the price, the status and the dates.
                @unless($paymentsOpen)
                    Online payment is not open, so we do not collect card or bank details.
                @endunless
            </li>
            <li>Puzzle progress: which puzzles you solved or skipped and when, whether you used the solution, how many wrong tries you made and how many hints you used.</li>
            <li>Rewards and reviews: stickers you earned, your ratings and anything you write in a review.</li>
            <li>Notifications we show you on the site, and your notification choices.</li>
            <li>A history of changes to your account details, including the old and new values.</li>
            <li>Sign-in and technical data: your IP address, your browser's description of itself and when you were last active. Failed sign-ins are counted by email and IP address to slow down password guessing. Our web server and the services in front of it may log requests.</li>
        </ul>
    </section>

    <section>
        <h2>Why we use it</h2>
        <ul>
            <li>To run your account, save your progress and give you your stickers.</li>
            <li>To handle orders and send medals.</li>
            <li>To send emails about your challenges and medals, and password reset links. You can turn challenge and medal emails off in your profile.</li>
            <li>To keep the site secure and fix faults.</li>
        </ul>
        <p>We do not sell your data, and the site has no advertising or analytics trackers of its own.</p>
    </section>

    <section>
        <h2>What other people can see</h2>
        <ul>
            <li>Your profile is private unless you make it public. A public profile shows your name, username, photo, bio, the month you joined, how many puzzles and challenges you completed, your stickers and your completed challenges with their dates. It does not show your email address or your shipping address.</li>
            <li>A profile photo is stored as a public file. Someone who knows or guesses its web address can open it even when your profile is private.</li>
            <li>If our staff make your review public, it can appear on our home page with your first name, the challenge name, your rating and your text.</li>
            <li>Our staff can see account, order, progress and delivery information to run the service.</li>
        </ul>
    </section>

    <section>
        <h2>Cookies and browser storage</h2>
        <ul>
            <li>A session cookie keeps you signed in and a security cookie protects forms. They expire after about two hours without use.</li>
            <li>If you tick "Remember me", a further cookie keeps you signed in for longer, until you log out.</li>
            <li>Your browser's own storage keeps the moves of a half-solved puzzle so you can carry on, and your choice of board theme.</li>
        </ul>
    </section>

    <section>
        <h2>Other services that receive data</h2>
        <ul>
            <li>Cloudflare: traffic to the site passes through it, including your IP address.</li>
            <li>Google Fonts: your browser loads our fonts from Google, which receives your IP address and browser details.</li>
            <li>YouTube or Vimeo: a challenge page with a video loads their player, which may set its own cookies.</li>
            <li>Our email delivery service: your email address and the content of the emails we send you.</li>
            <li>Couriers, including EasyParcel: your name, shipping address and email address, to deliver a medal.</li>
        </ul>
        <p>Our puzzles come from the Lichess puzzle database. We do not send Lichess anything about you. Links to other sites, including sharing buttons, send you to them only when you click.</p>
        <p>These services may process data outside Malaysia. Our own server is in: <x-legal.value field="hosting_location" /></p>
    </section>

    <section>
        <h2>How long we keep it</h2>
        <p>The site does not delete records on a timer, apart from expired sign-in sessions. Deleting an account removes its records, as described below.</p>
        <p><x-legal.value field="data_retention" /></p>
    </section>

    <section>
        <h2>Deleting your account</h2>
        <p>You can delete your account from your profile page. This removes your account, saved address, profile photo, orders, enrollments, puzzle progress, stickers, reviews, medal requests, site notifications, sign-in sessions and the history of changes to your account.</p>
        <p>We keep a record that an account was deleted: its number, who deleted it and when, with no name or contact details. Copies may remain for a while in backups and server logs, and couriers and our email delivery service keep what they already hold.</p>
    </section>

    <section>
        <h2>Your rights</h2>
        <p>Under Malaysia's Personal Data Protection Act 2010 you can ask to see the personal data we hold about you, ask us to correct it, withdraw your consent or ask us to limit how we use it. Email us using the address above. You can change most of your details on your profile page.</p>
        <p>We need your name, email address and password to give you an account, and a shipping address to send a medal. Everything else on your profile is optional.</p>
    </section>

    <section>
        <h2>Age</h2>
        <p><x-legal.value field="minimum_age" /></p>
    </section>

    <section>
        <h2>Changes</h2>
        <p>If we change this policy, we will update this page and its effective date.</p>
    </section>
    </div>

    <div id="ms" lang="ms" class="scroll-mt-24 space-y-8 border-t border-neutral-200 pt-8">
    <section>
        <h2>Dasar Privasi</h2>
        <p>Berkuat kuasa mulai: <x-legal.value field="effective_date" /></p>
    </section>

    <section>
        <h2>Siapa kami</h2>
        <p>Chess Puzzle Challenge dikendalikan oleh perniagaan di bawah. Dasar ini menerangkan data yang kami simpan tentang anda, sebabnya, dan siapa lagi yang menerimanya.</p>
        <x-legal.business :$draft lang="ms" />
    </section>

    <section>
        <h2>Data yang kami simpan</h2>
        <ul>
            <li>Akaun: nama, alamat e-mel dan kata laluan anda. Kata laluan disimpan dalam bentuk cincangan (hash), bukan seperti yang anda taip.</li>
            <li>Profil, hanya jika anda menambahnya: nama pengguna, biodata ringkas, foto profil dan sama ada profil anda terbuka kepada umum.</li>
            <li>Alamat penghantaran, jika anda menyimpannya dalam profil atau memberikannya semasa meminta pingat. Setiap permintaan pingat menyimpan salinannya sendiri, berserta butiran kurier dan penjejakan.</li>
            <li>Pesanan dan penyertaan: apa yang anda pilih, harga, status dan tarikh.
                @unless($paymentsOpen)
                    Pembayaran dalam talian belum dibuka, jadi kami tidak mengumpul butiran kad atau bank.
                @endunless
            </li>
            <li>Kemajuan teka-teki: teka-teki yang anda selesaikan atau langkau dan masanya, sama ada anda menggunakan jawapan, bilangan cubaan yang salah dan bilangan petunjuk yang digunakan.</li>
            <li>Ganjaran dan ulasan: pelekat digital yang anda peroleh, penilaian anda dan apa-apa yang anda tulis dalam ulasan.</li>
            <li>Pemberitahuan yang kami paparkan di laman ini, dan pilihan pemberitahuan anda.</li>
            <li>Sejarah perubahan pada butiran akaun anda, termasuk nilai lama dan baharu.</li>
            <li>Data log masuk dan teknikal: alamat IP anda, maklumat pelayar anda dan masa terakhir anda aktif. Log masuk yang gagal dikira mengikut e-mel dan alamat IP untuk memperlahankan cubaan meneka kata laluan. Pelayan web kami dan perkhidmatan di hadapannya mungkin merekodkan permintaan.</li>
        </ul>
    </section>

    <section>
        <h2>Sebab kami menggunakannya</h2>
        <ul>
            <li>Untuk mengurus akaun anda, menyimpan kemajuan anda dan memberikan pelekat anda.</li>
            <li>Untuk mengurus pesanan dan menghantar pingat.</li>
            <li>Untuk menghantar e-mel tentang cabaran dan pingat anda, serta pautan tetapan semula kata laluan. Anda boleh mematikan e-mel cabaran dan pingat dalam profil anda.</li>
            <li>Untuk menjaga keselamatan laman dan membaiki kerosakan.</li>
        </ul>
        <p>Kami tidak menjual data anda, dan laman ini tidak mempunyai penjejak iklan atau analitik sendiri.</p>
    </section>

    <section>
        <h2>Apa yang boleh dilihat oleh orang lain</h2>
        <ul>
            <li>Profil anda adalah peribadi melainkan anda membukanya kepada umum. Profil umum memaparkan nama, nama pengguna, foto, biodata, bulan anda mendaftar, bilangan teka-teki dan cabaran yang anda selesaikan, pelekat anda dan cabaran yang telah selesai berserta tarikhnya. Ia tidak memaparkan alamat e-mel atau alamat penghantaran anda.</li>
            <li>Foto profil disimpan sebagai fail umum. Sesiapa yang mengetahui atau meneka alamat webnya boleh membukanya walaupun profil anda peribadi.</li>
            <li>Jika kakitangan kami menjadikan ulasan anda umum, ia boleh dipaparkan di laman utama kami dengan nama pertama anda, nama cabaran, penilaian dan teks anda.</li>
            <li>Kakitangan kami boleh melihat maklumat akaun, pesanan, kemajuan dan penghantaran untuk menjalankan perkhidmatan ini.</li>
        </ul>
    </section>

    <section>
        <h2>Kuki dan storan pelayar</h2>
        <ul>
            <li>Kuki sesi mengekalkan log masuk anda dan kuki keselamatan melindungi borang. Kedua-duanya tamat selepas kira-kira dua jam tidak digunakan.</li>
            <li>Jika anda menanda "Remember me" (ingat saya), satu lagi kuki mengekalkan log masuk anda lebih lama, sehingga anda log keluar.</li>
            <li>Storan pelayar anda menyimpan langkah teka-teki yang belum selesai supaya anda boleh menyambungnya, dan pilihan tema papan anda.</li>
        </ul>
    </section>

    <section>
        <h2>Perkhidmatan lain yang menerima data</h2>
        <ul>
            <li>Cloudflare: trafik ke laman ini melaluinya, termasuk alamat IP anda.</li>
            <li>Google Fonts: pelayar anda memuatkan fon kami daripada Google, yang menerima alamat IP dan maklumat pelayar anda.</li>
            <li>YouTube atau Vimeo: halaman cabaran yang mempunyai video memuatkan pemain mereka, yang mungkin menetapkan kuki sendiri.</li>
            <li>Perkhidmatan penghantaran e-mel kami: alamat e-mel anda dan kandungan e-mel yang kami hantar kepada anda.</li>
            <li>Syarikat kurier, termasuk EasyParcel: nama, alamat penghantaran dan alamat e-mel anda, untuk menghantar pingat.</li>
        </ul>
        <p>Teka-teki kami diambil daripada pangkalan data teka-teki Lichess. Kami tidak menghantar apa-apa tentang anda kepada Lichess. Pautan ke laman lain, termasuk butang kongsi, hanya membawa anda ke sana apabila anda mengkliknya.</p>
        <p>Perkhidmatan ini mungkin memproses data di luar Malaysia. Pelayan kami sendiri terletak di: <x-legal.value field="hosting_location" /></p>
    </section>

    <section>
        <h2>Berapa lama kami menyimpannya</h2>
        <p>Laman ini tidak memadam rekod mengikut jadual, kecuali sesi log masuk yang telah tamat. Memadamkan akaun akan membuang rekodnya, seperti yang diterangkan di bawah.</p>
        <p><x-legal.value field="data_retention_ms" /></p>
    </section>

    <section>
        <h2>Memadamkan akaun anda</h2>
        <p>Anda boleh memadamkan akaun anda dari halaman profil. Ini membuang akaun, alamat yang disimpan, foto profil, pesanan, penyertaan, kemajuan teka-teki, pelekat, ulasan, permintaan pingat, pemberitahuan di laman, sesi log masuk dan sejarah perubahan akaun anda.</p>
        <p>Kami menyimpan rekod bahawa sesuatu akaun telah dipadamkan: nombornya, siapa yang memadamkannya dan bila, tanpa nama atau butiran hubungan. Salinan mungkin kekal buat sementara waktu dalam sandaran dan log pelayan, dan syarikat kurier serta perkhidmatan e-mel kami menyimpan apa yang sudah ada pada mereka.</p>
    </section>

    <section>
        <h2>Hak anda</h2>
        <p>Di bawah Akta Perlindungan Data Peribadi 2010 Malaysia, anda boleh meminta untuk melihat data peribadi yang kami simpan tentang anda, meminta kami membetulkannya, menarik balik persetujuan anda atau meminta kami mengehadkan penggunaannya. E-mel kami di alamat di atas. Anda boleh mengubah kebanyakan butiran anda di halaman profil.</p>
        <p>Kami memerlukan nama, alamat e-mel dan kata laluan anda untuk memberi anda akaun, dan alamat penghantaran untuk menghantar pingat. Semua maklumat lain dalam profil adalah pilihan.</p>
    </section>

    <section>
        <h2>Umur</h2>
        <p><x-legal.value field="minimum_age_ms" /></p>
    </section>

    <section>
        <h2>Perubahan</h2>
        <p>Jika kami mengubah dasar ini, kami akan mengemas kini halaman ini dan tarikh kuat kuasanya.</p>
    </section>
    </div>
</x-legal.page>
