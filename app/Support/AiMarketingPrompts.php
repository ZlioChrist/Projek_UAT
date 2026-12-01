<?php

namespace App\Support;

class AiMarketingPrompts
{
    /**
     * @return array<int, array{title: string, prompt: string}>
     */
    public function quickTools(): array
    {
        return [
            [
                'title' => 'Strategi pemasaran',
                'prompt' => 'Bantu saya menyusun strategi pemasaran untuk usaha saya. Tanyakan maksimal dua hal penting tentang pelanggan sasaran, lokasi, menu unggulan, tujuan, atau anggaran jika belum tersedia. Buat rencana 7 hari yang realistis, langkah yang bisa dilakukan, ide konten, dan ukuran hasil. Jangan mengarang data usaha atau promo.',
            ],
            [
                'title' => 'Buat caption',
                'prompt' => 'Bantu saya menulis tiga pilihan caption media sosial untuk usaha kopi saya. Tanyakan nama menu atau promo, platform, dan gaya bahasa jika belum ada. Buat caption yang menarik, singkat, memiliki ajakan yang jelas, dan jangan mengarang harga, promo, lokasi, atau fakta.',
            ],
            [
                'title' => 'Susun strategi harga',
                'prompt' => 'Bantu saya menentukan strategi harga menu. Tanyakan biaya bahan, kemasan, biaya lain per porsi, dan target laba jika belum saya berikan. Jelaskan rumus harga dengan bahasa sederhana, lalu beri rekomendasi berdasarkan data. Jangan memberi harga pasti tanpa data biaya; tandai angka contoh sebagai simulasi.',
            ],
            [
                'title' => 'Susun menu',
                'prompt' => 'Bantu saya menyusun menu kafe atau roastery. Pertimbangkan pelanggan sasaran, alat, bahan, waktu penyajian, biaya, dan rentang harga. Tanyakan maksimal dua hal penting jika data belum tersedia, lalu berikan susunan menu awal dan alasan singkat. Jangan menjanjikan menu pasti laku.',
            ],
        ];
    }

    /**
     * @return array<int, array{category: string, title: string, image_url: ?string, prompt_text: string}>
     */
    public function all(): array
    {
        return [
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Foto kopi segar dengan cahaya alami',
                'image_url' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Ubah foto produk kopi ini menjadi foto cerah dengan warna pastel lembut, cahaya alami, permukaan kayu bersih, dan embun tipis pada gelas. Pertahankan bentuk serta warna minuman agar tetap nyata dan menggugah selera.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Suasana hangat untuk kopi andalan',
                'image_url' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat suasana foto kopi ini terasa hangat dan nyaman dengan uap tipis dari cangkir, cahaya samping yang lembut, serta tekstur latar yang kaya. Pertahankan tampilan kopi dan wadah aslinya.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Foto kopi dengan nuansa sinematik',
                'image_url' => 'https://images.unsplash.com/photo-1595928640742-38314ff36a28?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto kopi ini bernuansa sinematik dengan latar kayu gelap, bayangan dramatis, dan uap tipis di sekitar minuman. Jaga agar kopi tetap terlihat nyata, jelas, dan menggugah selera.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Foto produk minimalis dan cerah',
                'image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Tata ulang foto kopi ini dengan gaya minimalis, pencahayaan terang, detail crema yang tajam, dan latar kayu berwarna terang. Pertahankan komposisi sederhana dan jangan menambahkan tulisan.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Foto kopi dengan cahaya senja',
                'image_url' => 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Beri foto kopi ini cahaya senja keemasan dengan pantulan warna amber yang hangat dan latar kayu bergaya pedesaan. Pertahankan minuman sebagai fokus utama tanpa menambahkan objek yang tidak diminta.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Es kopi susu dengan embun segar',
                'image_url' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto es kopi susu yang terlihat segar dengan embun halus di sisi gelas, es batu yang jernih, dan cahaya pagi yang lembut. Tampilkan lapisan kopi dan susu dengan jelas, tanpa mengubah isi minuman dari foto sumber.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Cappuccino dengan latte art',
                'image_url' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Tonjolkan cappuccino dalam cangkir keramik dengan seni hias susu yang rapi, busa lembut, dan pencahayaan kafe yang hangat. Gunakan sudut foto dekat, fokus tajam pada permukaan kopi, dan latar belakang yang tidak ramai.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Biji kopi pilihan di atas meja',
                'image_url' => 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto biji kopi pilihan yang detail dan realistis di atas meja kayu dengan beberapa biji tersebar secara alami. Gunakan cahaya samping yang lembut, warna cokelat yang kaya, dan sisakan ruang kosong di sisi foto.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Seduhan kopi manual yang menenangkan',
                'image_url' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto proses seduh kopi manual dengan teko leher angsa, dripper, dan cangkir di meja yang rapi. Tangkap aliran air yang halus dan suasana pagi yang tenang. Pertahankan alat seduh agar terlihat wajar dan proporsional.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Kopi dan kudapan untuk teman santai',
                'image_url' => 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Susun foto secangkir kopi bersama kudapan sederhana di atas meja kafe. Gunakan cahaya jendela, alas meja bernuansa hangat, dan komposisi yang terasa akrab. Jangan menambahkan merek, harga, atau tulisan.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Espresso dengan crema keemasan',
                'image_url' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Tampilkan espresso sebagai fokus utama dengan crema keemasan yang terlihat jelas, cangkir sederhana, dan latar gelap yang elegan. Gunakan pencahayaan terarah dan detail realistis tanpa mengubah jenis minuman.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Kopi dingin dengan nuansa tropis',
                'image_url' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto kopi dingin dengan kesan tropis yang segar melalui cahaya matahari lembut dan aksen daun hijau di latar. Jaga agar gelas dan kopi tetap menjadi fokus, serta hindari menambahkan bahan yang tidak ada pada foto sumber.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Kemasan biji kopi siap dibawa',
                'image_url' => 'https://images.unsplash.com/photo-1559525839-b184a4d698c7?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto kemasan biji kopi yang rapi dengan tekstur kertas yang nyata, pencahayaan studio lembut, dan latar sederhana. Pertahankan bentuk kemasan; sisakan area label kosong tanpa membuat nama merek atau tulisan baru.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Kopi di sudut kafe yang nyaman',
                'image_url' => 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Tempatkan sajian kopi sebagai fokus di sudut kafe yang nyaman dengan cahaya jendela, tanaman kecil, dan furnitur kayu. Jaga latar tetap lembut dan tidak ramai, serta pertahankan sajian utama dari foto sumber.',
            ],
            [
                'category' => 'FOTO PRODUK & VISUAL',
                'title' => 'Foto kopi dengan latar marmer',
                'image_url' => 'https://images.unsplash.com/photo-1497515114629-f71d768fd07c?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat foto produk kopi bergaya modern di atas permukaan marmer terang dengan bayangan alami yang lembut. Gunakan komposisi bersih dan warna yang tidak berlebihan. Jangan mengganti produk atau menambahkan teks.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Poster promo diskon 10%',
                'image_url' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat poster promosi kopi yang menarik dengan es kopi di atas latar kayu hangat. Tampilkan tulisan “Diskon 10%” dengan jelas, gunakan pencahayaan lembut dan tata letak modern. Jangan menambahkan harga atau syarat yang tidak disebutkan.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Promo beli dua dengan visual ceria',
                'image_url' => 'https://images.unsplash.com/photo-1507133754945-2f9f8c3258c7?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat visual promosi ceria dengan dua cangkir kopi berdampingan di meja kayu bergaya pedesaan. Sisakan ruang kosong yang cukup untuk tulisan penawaran, gunakan warna hangat, dan jangan mengarang harga atau syarat promo.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Banner promo akhir pekan',
                'image_url' => 'https://images.unsplash.com/photo-1511920170033-f8396924c348?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat visual promosi akhir pekan yang elegan dengan secangkir espresso dan biji kopi di permukaan kayu gelap. Gunakan tata letak minimalis dan sisakan area tulisan yang mudah dibaca untuk detail promo.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Flyer promo kopi dan pastry',
                'image_url' => 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat selebaran promo kopi dan kudapan di atas meja kayu dengan uap tipis dari cangkir. Sisakan tempat untuk label diskon, atur informasi secara rapi, dan jangan menulis besaran diskon yang belum diberikan.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Visual grand opening kedai',
                'image_url' => 'https://images.unsplash.com/photo-1512568400610-62da28bc8a13?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat visual perayaan pembukaan kedai dengan secangkir kopi di atas nampan kayu, pencahayaan hangat, dan ruang kosong untuk judul serta penawaran. Jangan mengarang nama kedai, tanggal, atau promo.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Promo waktu santai sore',
                'image_url' => 'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat poster promo suasana sore dengan segelas kopi, cahaya matahari keemasan, dan meja kafe yang nyaman. Sisakan area kosong untuk jam promo dan ketentuan; jangan mengarang angka atau waktu.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Peluncuran menu kopi baru',
                'image_url' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat poster peluncuran menu kopi dengan tampilan produk yang menggugah selera dan komposisi modern. Sediakan ruang untuk nama menu serta tanggal peluncuran, tetapi jangan membuat tulisan atau fakta yang belum diberikan.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Paket kopi dan kudapan',
                'image_url' => 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Rancang visual paket kopi dan kudapan dengan kedua produk terlihat jelas dan seimbang. Gunakan latar hangat dan sediakan ruang untuk nama paket serta harga. Jangan menentukan harga sendiri.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Kartu apresiasi pelanggan',
                'image_url' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat rancangan kartu apresiasi pelanggan untuk kedai kopi dengan ilustrasi cangkir sederhana, warna hangat, dan beberapa kotak kosong sebagai penanda kunjungan. Jangan menambahkan jumlah kunjungan atau hadiah yang belum ditentukan.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Promo untuk pelanggan baru',
                'image_url' => 'https://images.unsplash.com/photo-1512568400610-62da28bc8a13?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat visual sambutan bagi pelanggan baru dengan sajian kopi yang menarik dan suasana kedai yang ramah. Sisakan tempat untuk detail penawaran; gunakan penanda “[ISI PROMO]” dan jangan mengarang diskon.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Promo kopi untuk dibawa pulang',
                'image_url' => 'https://images.unsplash.com/photo-1521017432531-fbd92d768814?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat poster kopi bawa pulang dengan gelas praktis sebagai fokus dan latar kafe yang cerah. Sisakan ruang untuk ajakan memesan dan detail promo, tanpa membuat harga atau nama merek.',
            ],
            [
                'category' => 'PROMO & DISKON',
                'title' => 'Penawaran spesial hari ini',
                'image_url' => 'https://images.unsplash.com/photo-1498804103079-a6351b050096?auto=format&fit=crop&w=900&q=80',
                'prompt_text' => 'Buat desain penawaran spesial harian yang sederhana dengan secangkir kopi dan kontras warna yang mudah dibaca. Gunakan penanda “[NAMA MENU]” dan “[DETAIL PROMO]”; jangan mengarang isi penawaran.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Konsep logo kedai minimalis',
                'image_url' => null,
                'prompt_text' => 'Buat konsep logo kedai kopi yang modern, bersih, dan minimalis. Gunakan simbol biji kopi atau cangkir yang sederhana, huruf geometris yang seimbang, dan tampilan ilustrasi vektor di latar polos. Gunakan placeholder “[NAMA KEDAI]”.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Mockup kemasan cup dan stiker',
                'image_url' => null,
                'prompt_text' => 'Buat contoh kemasan gelas kopi dingin dan kantong biji kopi dari kertas kraft dengan stiker merek yang serasi. Tampilkan tekstur kemasan yang realistis dan pencahayaan studio yang bersih. Gunakan label kosong tanpa membuat nama merek.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Konsep plang dan signage kedai',
                'image_url' => null,
                'prompt_text' => 'Buat konsep tampilan depan kedai kopi lokal yang nyaman dengan papan nama gantung, jendela beridentitas, dan cahaya alami. Gunakan detail yang terasa akrab dan realistis; sisakan papan nama tanpa tulisan agar dapat disunting.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Palet warna identitas kedai kopi',
                'image_url' => null,
                'prompt_text' => 'Buat papan inspirasi identitas visual kedai kopi dengan palet warna, contoh tekstur, bentuk ikon, dan gaya huruf yang selaras. Tampilkan pilihan warna yang mudah diterapkan pada kemasan dan media sosial. Jangan menambahkan nama atau slogan rekaan.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Desain gelas kopi bawa pulang',
                'image_url' => null,
                'prompt_text' => 'Buat contoh desain gelas kopi bawa pulang dengan identitas visual sederhana, satu warna utama, dan ikon biji kopi yang khas. Tampilkan gelas dari beberapa sisi dengan latar studio bersih. Sisakan area logo tanpa tulisan.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Kemasan biji kopi yang berkarakter',
                'image_url' => null,
                'prompt_text' => 'Buat rancangan kemasan biji kopi yang terlihat berkarakter dan mudah dikenali, memakai bahan kertas dengan detail realistis. Sediakan bidang label untuk nama produk, asal, dan informasi sangrai tanpa mengisi fakta yang belum diberikan.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Identitas visual bernuansa Nusantara',
                'image_url' => null,
                'prompt_text' => 'Buat konsep identitas kedai kopi yang memadukan nuansa tradisional Nusantara dengan tampilan modern. Gunakan motif lokal secara halus, warna alami, dan simbol kopi sederhana. Hindari ornamen berlebihan dan tulisan yang tidak diminta.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Menu cetak yang rapi dan mudah dibaca',
                'image_url' => null,
                'prompt_text' => 'Buat tata letak menu cetak kedai kopi yang rapi, mudah dipindai, dan nyaman dibaca. Kelompokkan bagian minuman dan makanan, sisakan ruang untuk nama serta harga, dan gunakan teks contoh berupa penanda saja.',
            ],
            [
                'category' => 'LOGO & BRANDING',
                'title' => 'Stiker segel untuk kemasan kopi',
                'image_url' => null,
                'prompt_text' => 'Buat rancangan stiker segel kemasan kopi berbentuk sederhana dengan ikon cangkir atau biji kopi, garis yang tegas, dan palet warna hangat. Pastikan desain tetap terbaca saat dicetak kecil dan sisakan ruang untuk nama kedai.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption peluncuran menu baru',
                'image_url' => null,
                'prompt_text' => 'Tulis tiga teks unggahan Instagram yang hangat untuk peluncuran menu kopi baru. Buat pilihan dengan gaya berbeda, ajakan berkunjung, dan tagar yang sesuai. Jangan mengarang nama menu, rasa, harga, atau lokasi yang belum saya berikan.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption promo jam sepi',
                'image_url' => null,
                'prompt_text' => 'Tulis teks promosi untuk menarik pelanggan pada jam yang sepi. Buat penawaran, waktu, syarat, dan ajakan yang mudah dipahami. Tanyakan detail promo jika belum diberikan dan jangan mengarang harga atau ketentuannya.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption suasana pagi di kedai',
                'image_url' => null,
                'prompt_text' => 'Tulis tiga teks unggahan singkat tentang suasana menikmati kopi pada pagi hari. Gunakan gaya hangat dan akrab, lalu sertakan ajakan ringan untuk mampir. Jangan mengarang jam buka, alamat, atau menu.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption cerita di balik secangkir kopi',
                'image_url' => null,
                'prompt_text' => 'Buat tiga teks unggahan yang bercerita tentang proses menikmati secangkir kopi dengan gaya sederhana dan menyentuh. Jika informasi asal biji atau proses seduh belum diberikan, jangan membuat cerita seolah-olah itu fakta.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption foto produk kopi',
                'image_url' => null,
                'prompt_text' => 'Buat lima teks unggahan untuk foto produk kopi yang saya lampirkan. Sesuaikan kata-kata dengan hal yang benar-benar tampak pada foto, buat kalimat ringkas, dan tutup dengan ajakan yang tidak memaksa.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Balasan ulasan pelanggan',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menyusun balasan yang ramah dan tulus untuk ulasan pelanggan berikut. Tanggapi isi ulasan secara spesifik, jangan berdebat, dan jangan menjanjikan tindakan yang belum pasti. Ulasan: [TEMPEL ULASAN].',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption interaktif untuk pengikut',
                'image_url' => null,
                'prompt_text' => 'Buat lima teks unggahan interaktif untuk mengajak pengikut bercerita tentang kebiasaan minum kopi mereka. Gunakan pertanyaan ringan, bahasa santai, dan hindari pertanyaan yang meminta data pribadi.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Deskripsi menu yang menggugah selera',
                'image_url' => null,
                'prompt_text' => 'Tulis deskripsi singkat dan menarik untuk menu berikut berdasarkan bahan dan rasa yang saya berikan. Buat tiga versi dengan gaya berbeda. Jangan menambah klaim rasa, bahan, manfaat kesehatan, atau harga yang belum disebutkan. Menu: [NAMA DAN DETAIL MENU].',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Caption terima kasih kepada pelanggan',
                'image_url' => null,
                'prompt_text' => 'Tulis teks unggahan ucapan terima kasih kepada pelanggan kedai kopi dengan nada hangat dan tulus. Buat dua versi: satu singkat dan satu lebih personal. Jangan mengarang jumlah pelanggan, pencapaian, atau cerita tertentu.',
            ],
            [
                'category' => 'COPYWRITING & CAPTION',
                'title' => 'Pengumuman perubahan jam atau layanan',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menulis pengumuman yang jelas dan sopan tentang perubahan layanan kedai. Gunakan hanya detail yang saya berikan dan tandai informasi yang masih kosong dengan placeholder. Detail pengumuman: [ISI INFORMASI].',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Ide meningkatkan pelanggan kembali',
                'image_url' => null,
                'prompt_text' => 'Berikan tiga cara praktis agar pelanggan yang baru pertama datang mau kembali ke kedai. Sertakan langkah awal dan cara sederhana untuk mengukur hasilnya. Sesuaikan dengan informasi usaha yang saya berikan.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Ide kolaborasi usaha lokal',
                'image_url' => null,
                'prompt_text' => 'Berikan tiga ide kolaborasi yang realistis antara kedai kopi lokal dan usaha sekitar. Jelaskan manfaat bagi kedua pihak, langkah untuk memulai, dan cara sederhana mengukur hasilnya. Jangan mengarang nama usaha atau data lokasi.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Memetakan pelanggan utama kedai',
                'image_url' => null,
                'prompt_text' => 'Bantu saya membuat gambaran pelanggan utama kedai berdasarkan lokasi, menu, dan data yang saya berikan. Tanyakan maksimal dua hal yang penting, lalu susun kebutuhan, kebiasaan, dan cara menjangkau mereka. Bedakan fakta dari dugaan.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Menyusun keunikan usaha kopi',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menemukan keunikan kedai kopi dibanding pilihan lain di sekitar. Tanyakan tentang menu, layanan, suasana, dan pelanggan jika belum jelas. Berikan beberapa kemungkinan yang realistis tanpa mengklaim bahwa usaha saya paling unggul.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Mengatur pelayanan saat kedai ramai',
                'image_url' => null,
                'prompt_text' => 'Beri langkah praktis untuk menjaga pelayanan tetap rapi saat kedai ramai. Pertimbangkan alur pemesanan, pembagian tugas, persiapan bahan, dan komunikasi dengan pelanggan. Tanyakan maksimal dua hal bila kondisi kedai belum dijelaskan.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Mengurangi bahan terbuang',
                'image_url' => null,
                'prompt_text' => 'Bantu saya mencari cara mengurangi bahan yang terbuang di kedai kopi. Tanyakan bahan yang sering tersisa dan pola penjualan jika belum tersedia. Susun langkah pencatatan serta percobaan sederhana tanpa mengorbankan mutu atau keamanan pangan.',
            ],
            [
                'category' => 'STRATEGI BISNIS',
                'title' => 'Membuat pengalaman pelanggan yang berkesan',
                'image_url' => null,
                'prompt_text' => 'Berikan lima ide sederhana agar pengalaman pelanggan di kedai terasa lebih berkesan, mulai dari sambutan, pemesanan, penyajian, hingga kunjungan berikutnya. Sesuaikan dengan kapasitas usaha dan jangan menjanjikan hasil penjualan tertentu.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Rencana pemasaran 7 hari',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menyusun rencana pemasaran kedai kopi selama 7 hari. Tanyakan maksimal dua hal penting jika data usaha, pelanggan sasaran, menu unggulan, tujuan, atau anggaran belum tersedia. Buat langkah harian yang sederhana, ide konten, ajakan pelanggan, dan ukuran hasil. Jangan mengarang harga, promo, atau data usaha.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Kalender konten media sosial',
                'image_url' => null,
                'prompt_text' => 'Susun kalender konten media sosial untuk kedai kopi selama dua minggu. Seimbangkan cerita menu, suasana kedai, edukasi ringan, dan interaksi. Tanyakan platform serta tujuan bila belum disebutkan, dan jangan mengarang promo atau fakta usaha.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Kampanye menu andalan',
                'image_url' => null,
                'prompt_text' => 'Buat rancangan promosi sederhana untuk memperkenalkan menu andalan kedai. Susun pesan utama, ide foto, teks unggahan, ajakan bertindak, dan cara mengukur respons. Gunakan hanya detail menu yang saya berikan.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Promosi dari mulut ke mulut',
                'image_url' => null,
                'prompt_text' => 'Berikan ide agar pelanggan terdorong merekomendasikan kedai kopi kepada teman secara alami. Buat langkah yang mudah dilakukan, tidak memaksa, dan tidak bergantung pada diskon besar. Jelaskan cara mengamati hasilnya.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Meningkatkan kunjungan pada hari kerja',
                'image_url' => null,
                'prompt_text' => 'Susun beberapa percobaan pemasaran untuk meningkatkan kunjungan pada hari kerja. Tanyakan hari dan jam yang biasanya sepi, lalu berikan ide konten atau kerja sama yang sesuai. Jangan mengarang data penjualan maupun besaran promo.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Ide pemasaran dengan anggaran kecil',
                'image_url' => null,
                'prompt_text' => 'Buat daftar ide pemasaran kedai kopi yang hemat biaya dan bisa dikerjakan sendiri. Kelompokkan berdasarkan waktu, biaya, dan tingkat usaha. Tanyakan batas anggaran jika belum diberikan dan jangan menjanjikan hasil tertentu.',
            ],
            [
                'category' => 'STRATEGI PEMASARAN',
                'title' => 'Evaluasi hasil promosi',
                'image_url' => null,
                'prompt_text' => 'Bantu saya mengevaluasi promosi berdasarkan tujuan, biaya, jumlah respons, dan penjualan yang saya berikan. Tunjukkan perhitungan sederhana, hal yang belum dapat disimpulkan, serta satu perubahan yang layak dicoba berikutnya.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Menentukan harga jual dari biaya',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menghitung saran harga jual minuman. Minta biaya bahan, kemasan, biaya lain per porsi, dan target laba jika belum saya berikan. Tunjukkan rumus dan perhitungannya dengan bahasa sederhana. Jangan memberi harga pasti tanpa data biaya; tandai contoh angka sebagai simulasi.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Mengevaluasi harga dan paket menu',
                'image_url' => null,
                'prompt_text' => 'Bantu saya mengevaluasi harga menu dan ide paket gabungan. Gunakan harga, biaya, jumlah terjual, dan informasi pesaing hanya jika saya berikan. Jelaskan manfaat, risiko, dan cara mencoba paket dalam waktu terbatas. Jangan mengarang data atau menjanjikan keuntungan.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Menghitung titik impas menu',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menghitung perkiraan titik impas untuk satu menu berdasarkan biaya tetap, biaya per porsi, dan harga jual yang saya berikan. Tampilkan rumus dan langkah hitung, tanyakan data yang kurang, serta tandai asumsi dengan jelas.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Membandingkan ukuran dan harga minuman',
                'image_url' => null,
                'prompt_text' => 'Bantu saya membandingkan ukuran sajian dan harga beberapa minuman. Pertimbangkan biaya bahan, kemasan, dan persepsi nilai. Gunakan angka hanya dari data saya, lalu jelaskan pilihan yang paling mudah dipahami pelanggan.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Menilai kelayakan paket hemat',
                'image_url' => null,
                'prompt_text' => 'Nilai kelayakan paket hemat dari daftar menu, harga, dan biaya yang saya berikan. Tunjukkan dampaknya pada nilai transaksi dan margin secara terpisah. Jangan menyimpulkan untung sebelum semua biaya diketahui.',
            ],
            [
                'category' => 'STRATEGI HARGA',
                'title' => 'Menyesuaikan harga tanpa mengejutkan pelanggan',
                'image_url' => null,
                'prompt_text' => 'Bantu saya merencanakan perubahan harga secara wajar. Pertimbangkan penyebab kenaikan biaya, pilihan ukuran atau menu, waktu pengumuman, dan cara menjelaskan kepada pelanggan. Jangan menyarankan angka tanpa data biaya.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Menyusun menu yang seimbang',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menyusun menu kedai kopi yang ringkas dan seimbang. Pertimbangkan pelanggan sasaran, alat yang tersedia, bahan, waktu penyajian, biaya, dan harga. Jika data belum ada, tanyakan maksimal dua hal lalu berikan kerangka menu awal dengan asumsi yang disebutkan.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Ide menu baru sesuai pelanggan',
                'image_url' => null,
                'prompt_text' => 'Buat beberapa ide menu baru untuk kedai kopi saya berdasarkan pelanggan sasaran dan bahan yang tersedia. Untuk tiap ide, jelaskan rasa utama, bahan, tingkat kerumitan, dan cara menguji minat pelanggan. Jangan menganggap ide tersebut pasti laku.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Menu kopi untuk pemula',
                'image_url' => null,
                'prompt_text' => 'Bantu saya menyusun pilihan menu kopi yang mudah dipahami pelanggan pemula. Jelaskan karakter rasa dengan bahasa sederhana, kelompokkan minuman panas dan dingin bila sesuai, serta tanyakan alat dan bahan yang tersedia.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Menu tanpa kopi untuk pilihan tambahan',
                'image_url' => null,
                'prompt_text' => 'Buat ide menu nonkopi yang cocok sebagai pilihan tambahan di kedai saya. Sesuaikan dengan alat, bahan, waktu penyajian, dan pelanggan sasaran yang saya jelaskan. Jangan menganggap semua bahan tersedia atau menu pasti laku.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Menu musiman dengan bahan lokal',
                'image_url' => null,
                'prompt_text' => 'Buat beberapa konsep menu musiman yang memakai bahan lokal yang saya sebutkan. Untuk tiap konsep, jelaskan rasa, bahan utama, tingkat kesulitan, dan cara uji coba dalam jumlah terbatas. Jangan membuat klaim asal bahan tanpa informasi.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Menu ringkas untuk kedai kecil',
                'image_url' => null,
                'prompt_text' => 'Susun menu ringkas untuk kedai dengan ruang, alat, dan tenaga kerja terbatas. Utamakan bahan yang dapat dipakai bersama, persiapan sederhana, dan waktu penyajian yang masuk akal. Tanyakan kendala utama jika belum diketahui.',
            ],
            [
                'category' => 'PENYUSUNAN MENU',
                'title' => 'Memperbarui menu berdasarkan masukan pelanggan',
                'image_url' => null,
                'prompt_text' => 'Bantu saya meninjau menu berdasarkan masukan pelanggan dan data penjualan yang saya berikan. Kelompokkan menu yang dipertahankan, diperbaiki, atau diuji ulang, lalu jelaskan alasan dan data tambahan yang dibutuhkan.',
            ],
        ];
    }
}
