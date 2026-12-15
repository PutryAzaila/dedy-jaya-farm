<?php

/*
|--------------------------------------------------------------------------
| Smart search dictionaries (Indonesian slang, abbreviations, units)
|--------------------------------------------------------------------------
|
| Read by App\Services\Search\SearchDictionary and interpreted by the pure
| App\Services\Search\SearchQueryParser. Every entry is lowercase; phrases
| may contain spaces ("di bawah", "idul adha") and are matched longest
| first. Breed names and aliases come from the `breeds` table instead.
|
| This file must stay a plain array (no env() / helpers): unit tests load it
| directly without booting the framework.
|
*/

return [

    // Longest accepted query (characters) after normalisation.
    'max_length' => 100,

    // Bare price ("sapi 25jt") matches ±this fraction; bare weight ±weight_tolerance.
    'price_tolerance' => 0.15,
    'weight_tolerance' => 0.10,

    // Relaxation widens a price range by this fraction when nothing matched.
    'relax_price_widen' => 0.20,

    // Highest amount the parser accepts (Rp 999.999.999.999).
    'max_amount' => 999_999_999_999,

    // A bare number without unit/context at or above this is read as a price in Rupiah.
    'bare_price_threshold' => 100_000,

    // In a price context ("budget 25", "harga 3"), a bare number below this means "juta".
    'price_context_million_below' => 1_000,

    // "dewasa" minimum age when no species is known; young-animal words ("anakan", "cempe", "pedet") max age.
    'adult_min_months' => 12,
    'young_max_months' => 8,

    // Typo suggestion ("Maksud Anda"): words shorter than min_length are never corrected.
    'typo' => [
        'min_length' => 4,
        'max_distance_short' => 1, // 4–5 characters
        'max_distance_long' => 2,  // 6+ characters
        'long_from' => 6,
    ],

    'species' => [
        'cow' => ['sapi', 'sp', 'spi', 'lembu', 'jawir', 'moo', 'cow', 'cows', 'cattle', 'sapi potong', 'sapi pedaging'],
        'goat' => ['kambing', 'kmb', 'kmbg', 'kambng', 'kbg', 'kmbng', 'wedus', 'wedhus', 'embek', 'mbek', 'goat', 'goats'],
    ],

    // Sheep words: we only sell goats, so they map to goats plus a friendly hint.
    'sheep' => ['domba', 'dombа', 'biri', 'biri biri', 'gibas', 'sheep', 'domba garut'],

    'gender' => [
        'jantan' => ['jantan', 'jtn', 'jtan', 'jntn', 'jntan', 'jant', 'cowok', 'cowo', 'laki', 'laki laki', 'pejantan', 'pjtn', 'male'],
        'betina' => ['betina', 'btn', 'btina', 'btna', 'btin', 'cewek', 'cewe', 'perempuan', 'induk', 'indukan', 'female', 'babon'],
    ],

    'status' => [
        'available' => ['ready', 'redy', 'rdy', 'redi', 'ready stock', 'siap jual', 'dijual', 'tersedia', 'available', 'ready stok'],
        'booked' => ['dipesan', 'booked', 'dibooking', 'booking', 'dp', 'keep', 'dikeep', 'sudah dipesan'],
        'sold' => ['laku', 'sold', 'terjual', 'sudah terjual', 'sold out', 'habis'],
    ],

    'qurban' => ['qurban', 'kurban', 'korban', 'qorban', 'qurbán', 'idul adha', 'iduladha', 'idhul adha', 'lebaran haji', 'hari raya haji'],

    'sort' => [
        'price_asc' => ['murah', 'murce', 'murmer', 'termurah', 'hemat', 'ekonomis', 'cheap', 'cheapest', 'paling murah', 'harga miring'],
        'price_desc' => ['mahal', 'termahal', 'premium', 'super', 'paling mahal', 'kualitas super'],
        'weight_desc' => ['gede', 'besar', 'jumbo', 'terberat', 'gemuk', 'big', 'biggest', 'terbesar', 'paling besar', 'paling berat'],
        'weight_asc' => ['kecil', 'mini', 'teringan', 'terkecil', 'small', 'paling kecil'],
        'newest' => ['terbaru', 'baru', 'newest', 'paling baru', 'baru datang'],
    ],

    'age_words' => [
        // Each: [kind, implied species or null]
        'dewasa' => ['adult', null],
        'adult' => ['adult', null],
        'anakan' => ['young', null],
        'anak' => ['young', null],
        'cempe' => ['young', 'goat'],
        'cempek' => ['young', 'goat'],
        'pedet' => ['young', 'cow'],
        'pedhet' => ['young', 'cow'],
    ],

    // Number units (matched as their own token after "300kg" → "300 kg"). "an" variants ("jutaan") mean a band.
    'units' => [
        'million' => ['juta', 'jt', 'j', 'm', 'jeti', 'jete', 'jta', 'juta rupiah'],
        'thousand' => ['ribu', 'rb', 'k', 'rebu', 'rbu', 'ribu rupiah'],
        'kg' => ['kg', 'kilo', 'kilogram', 'kgs'],
        'year' => ['th', 'thn', 'tahun', 'taon', 'tahunan', 'year', 'years', 'yo'],
        'month' => ['bln', 'bulan', 'month', 'months', 'bl'],
    ],

    'operators' => [
        'max' => ['di bawah', 'dibawah', 'bawah', 'max', 'maks', 'maksimal', 'maximal', 'maksimum', 'maximum', '<', 'kurang dari', 'krg dari', 'budget', 'budjet', 'bujet', 'anggaran', 'dana', 'tidak lebih dari', 'under', 'below', 'paling banyak', 'sampai', 'hingga', 'sd'],
        'min' => ['di atas', 'diatas', 'atas', 'min', 'minimal', 'minimum', 'mulai', 'mulai dari', '>', 'lebih dari', 'lbh dari', 'above', 'over', 'dari', 'paling sedikit'],
    ],

    // Operators written after the amount: "2 tahun ke atas", "300 kg keatas", "5jt ke bawah".
    'postfix_operators' => [
        'min' => ['ke atas', 'keatas', 'lebih', 'plus', 'up'],
        'max' => ['ke bawah', 'kebawah', 'kurang'],
    ],

    // Words joining two amounts into a range ("25 sampai 30jt", "300-400 kg", "antara 2 dan 3 juta").
    'range_words' => ['sampai', 'hingga', 'sd', 'to', '-', 'ke', 'until', 'smp', 'sampe'],

    // Words that may precede a range ("antara", "dari"); "dan" joins only after "antara".
    'range_openers' => ['antara', 'dari', 'kisaran', 'range', 'between', 'mulai'],

    // Context words deciding what a bare number means.
    'context' => [
        'price' => ['harga', 'hrg', 'hrga', 'seharga', 'rp', 'rupiah', 'idr', 'budget', 'budjet', 'bujet', 'anggaran', 'dana', 'duit', 'uang', 'price', 'kisaran harga'],
        'weight' => ['bobot', 'berat', 'bb', 'timbangan', 'weight', 'berat badan', 'bobotnya'],
        'age' => ['umur', 'usia', 'age', 'umr'],
    ],

    // Approximation words ("sekitar 25jt") — absorbed, the bare amount is already ±tolerance.
    'approx' => ['sekitar', 'sktr', 'kisaran', 'kira', 'kira kira', 'kurang lebih', 'kurleb', 'around', 'about', 'sekitaran'],

    // Words announcing a tag / QR code: "no 12", "nomor DJF-1001", "kode Q001".
    'code_words' => ['no', 'nomor', 'nomer', 'nmr', 'kode', 'tag', 'id', 'eartag', 'ear tag'],

    // Short letter prefixes that are never tag-code prefixes (e.g. "bb35" means weight 35, not code BB35).
    'non_code_prefixes' => ['bb', 'rp', 'no', 'jt', 'rb', 'kg', 'th', 'thn', 'bln', 'k', 'm', 'j', 'umur', 'usia', 'max', 'min', 'maks', 'idr', 'sd', 'yo', 'bl', 'ke', 'to', 'an', 'kgs', 'umr', 'tag', 'id', 'nmr', 'kode', 'nomor', 'nomer'],

    // Words ignored entirely (old list + chat slang). "ada" is here (not a status): "ada sapi?" is a question.
    'stopwords' => [
        'yang', 'yg', 'ternak', 'hewan', 'hewan ternak', 'binatang', 'untuk', 'utk', 'buat', 'bwt', 'saya', 'aku', 'sy', 'gw', 'gue',
        'cari', 'carikan', 'nyari', 'mencari', 'dicari', 'tolong', 'tlg', 'dengan', 'dgn', 'di', 'dan', 'atau', 'ato', 'ekor', 'ekr',
        'gk', 'ga', 'gak', 'nggak', 'ngga', 'enggak', 'tidak', 'tdk', 'brp', 'berapa', 'bgt', 'banget', 'aja', 'saja', 'ada', 'adakah',
        'mau', 'pengen', 'pingin', 'pgn', 'ingin', 'gan', 'agan', 'min', 'mimin', 'kak', 'kakak', 'bang', 'bos', 'boss', 'dong', 'donk',
        'nih', 'sih', 'ya', 'yaa', 'yah', 'cuy', 'bro', 'sis', 'mas', 'mbak', 'pak', 'bu', 'juragan', 'apa', 'apakah', 'punya',
        'jual', 'beli', 'butuh', 'minta', 'info', 'infonya', 'masih', 'lagi', 'stok', 'stock', 'ekoran', 'per', 'satu', 'sekor', 'paling',
        'the', 'for', 'a', 'an', 'of', 'with', 'please', 'pls', 'want', 'need', 'any', 'nya', 'ini', 'itu', 'tsb', 'kah', 'deh',
        'yuk', 'ayo', 'kalau', 'kalo', 'klo', 'gimana', 'bagaimana', 'pengin', 'jg', 'juga', 'sama',
        // Buyer chat about buying terms or the occasion, not about which animal ("bisa nego?", "buat aqiqah").
        'bisa', 'bs', 'boleh', 'nego', 'cod', 'kirim', 'antar', 'diantar', 'sekarang', 'skrg', 'sehat', 'siap', 'potong',
        'aqiqah', 'akikah', 'aqiqoh',
    ],

    // Typeahead quick completions shown with example chips on the search page.
    'examples' => [
        'kambing PE jantan',
        'sapi qurban di bawah 25jt',
        'sapi limousin',
        'kambing 3 jutaan',
        'sapi bobot 300-400 kg',
    ],
];
