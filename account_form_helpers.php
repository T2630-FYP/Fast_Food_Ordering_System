<?php

/*
 * City choices adapted from https://github.com/AsyrafHussin/malaysia-postcodes
 * Dataset revision: 842ca633a72571d8b1cc7e445eefd536cb773f19
 * Postal city/locality names are kept alongside major city names.
 * George Town: https://tempahan.mbpp.gov.my/
 * Seberang Perai: https://www.mbsp.gov.my/index.php/en/hubungi-kami/lokasi
 *
 * MIT License
 *
 * Copyright (c) 2020-2025 Asyraf Hussin
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */

function easyorder_account_states()
{
    static $choices=array("Johor","Kedah","Kelantan","Melaka","Negeri Sembilan","Pahang","Perak","Perlis","Pulau Pinang","Sabah","Sarawak","Selangor","Terengganu","Kuala Lumpur","Labuan","Putrajaya");
    return $choices;
}

function easyorder_cities_by_state()
{
    static $choices=array(
	"Johor" => array(
		"Ayer Baloi", "Ayer Hitam", "Ayer Tawar 2", "Bandar Penawar", "Bandar Tenggara", "Batu Anam",
		"Batu Pahat", "Bekok", "Benut", "Bukit Gambir", "Bukit Pasir", "Chaah", "Endau", "Gelang Patah",
		"Gerisek", "Gugusan Taib Andak", "Ibrahim International Business District", "Iskandar Puteri", "Jementah",
		"Johor Bahru", "Kahang", "Kluang", "Kota Tinggi", "Kukup", "Kulai", "Labis", "Layang-Layang", "Masai",
		"Mersing", "Muar", "Pagoh", "Paloh", "Panchor", "Parit Jawa", "Parit Raja", "Parit Sulong",
		"Pasir Gudang", "Pekan Nenas", "Pengerang", "Pontian", "Rengam", "Rengit", "Segamat", "Semerah", "Senai",
		"Senggarang", "Seri Gading", "Seri Medan", "Simpang Rengam", "Sungai Mati", "Tangkak", "Tioman",
		"Ulu Tiram", "Yong Peng"
	),
	"Kedah" => array(
		"Alor Setar", "Ayer Hitam", "Baling", "Bandar Baharu", "Bandar Bahru", "Bedong", "Bukit Kayu Hitam",
		"Changloon", "Gurun", "Jeniang", "Jitra", "Karangan", "Kepala Batas", "Kodiang", "Kota Kuala Muda",
		"Kota Sarang Semut", "Kuala Kedah", "Kuala Ketil", "Kuala Nerang", "Kuala Pegang", "Kulim", "Kupang",
		"Langgar", "Langkawi", "Lunas", "Merbok", "Padang Serai", "Pendang", "Pokok Sena", "Serdang", "Sik",
		"Simpang Empat", "Sungai Petani", "Yan"
	),
	"Kelantan" => array(
		"Ayer Lanas", "Bachok", "Cherang Ruku", "Dabong", "Gua Musang", "Jeli", "Kem Desa Pahlawan", "Ketereh",
		"Kota Bharu", "Kuala Balah", "Kuala Krai", "Machang", "Melor", "Pasir Mas", "Pasir Puteh",
		"Pulai Chondong", "Rantau Panjang", "Selising", "Tanah Merah", "Temangan", "Tumpat", "Wakaf Bharu"
	),
	"Melaka" => array(
		"Alor Gajah", "Asahan", "Ayer Keroh", "Bemban", "Durian Tunggal", "Jasin", "Kem Trendak",
		"Kuala Sungai Baru", "Lubok China", "Masjid Tanah", "Melaka", "Merlimau", "Selandar", "Sungai Rambai",
		"Sungai Udang", "Tanjong Kling"
	),
	"Negeri Sembilan" => array(
		"Bahau", "Bandar Baru Enstek", "Bandar Seri Jempol", "Batu Kikir", "Gemas", "Gemencheh", "Johol", "Kota",
		"Kuala Klawang", "Kuala Pilah", "Labu", "Linggi", "Mantin", "Nilai", "Port Dickson",
		"Pusat Bandar Palong", "Rantau", "Rembau", "Rompin", "Seremban", "Si Rusa", "Simpang Durian",
		"Simpang Pertang", "Tampin", "Tanjong Ipoh"
	),
	"Pahang" => array(
		"Balok", "Bandar Pusat Jengka", "Bandar Tun Abdul Razak", "Benta", "Bentong", "Brinchang", "Bukit Fraser",
		"Bukit Goh", "Chenor", "Chini", "Damak", "Dong", "Gambang", "Genting Highlands", "Jaya Gading",
		"Jerantut", "Karak", "Kemayan", "Kuala Krau", "Kuala Lipis", "Kuala Rompin", "Kuantan", "Lanchang",
		"Lurah Bilut", "Maran", "Mentakab", "Muadzam Shah", "Padang Tengku", "Pekan", "Raub", "Ringlet", "Sega",
		"Sungai Koyan", "Sungai Lembing", "Sungai Ruan", "Tanah Rata", "Temerloh", "Triang"
	),
	"Perak" => array(
		"Ayer Tawar", "Bagan Datoh", "Bagan Serai", "Bandar Seri Iskandar", "Batu Gajah", "Batu Kurau",
		"Behrang Stesen", "Bidor", "Bota", "Bruas", "Changkat Jering", "Changkat Keruing", "Chemor",
		"Chenderiang", "Chenderong Balai", "Chikus", "Enggor", "Gerik", "Gopeng", "Hutan Melintang", "Intan",
		"Ipoh", "Jeram", "Kampar", "Kampung Gajah", "Kampung Kepayang", "Kamunting", "Kuala Kangsar",
		"Kuala Kurau", "Kuala Sepetang", "Lambor Kanan", "Langkap", "Lenggong", "Lumut", "Malim Nawar", "Manong",
		"Matang", "Padang Rengas", "Pangkor", "Pantai Remis", "Parit", "Parit Buntar", "Pengkalan Hulu", "Pusing",
		"Rantau Panjang", "Sauk", "Selama", "Selekoh", "Seri Manjung", "Simpang", "Simpang Ampat Semanggol",
		"Sitiawan", "Slim River", "Sungai Siput", "Sungai Sumun", "Sungkai", "Taiping", "Tanjong Malim",
		"Tanjong Piandang", "Tanjong Rambutan", "Tanjong Tualang", "Tapah", "Tapah Road", "Teluk Intan", "Temoh",
		"TLDM Lumut", "Trolak", "Trong", "Tronoh", "Ulu Bernam", "Ulu Kinta"
	),
	"Perlis" => array(
		"Arau", "Kaki Bukit", "Kangar", "Kuala Perlis", "Padang Besar", "Simpang Ampat"
	),
	"Pulau Pinang" => array(
		"Ayer Itam", "Balik Pulau", "Batu Ferringhi", "Batu Maung", "Bayan Lepas", "Bukit Mertajam",
		"Butterworth", "Gelugor", "George Town", "Jelutong", "Kepala Batas", "Kubang Semang", "Nibong Tebal",
		"Penaga", "Penang Hill", "Perai", "Permatang Pauh", "Pulau Pinang", "Seberang Perai", "Simpang Ampat",
		"Sungai Jawi", "Tanjong Bungah", "Tasek Gelugor", "Usm Pulau Pinang"
	),
	"Sabah" => array(
		"Beaufort", "Beluran", "Beverly", "Bongawan", "Inanam", "Keningau", "Kota Belud", "Kota Kinabalu",
		"Kota Kinabatangan", "Kota Marudu", "Kuala Penyu", "Kudat", "Kunak", "Lahad Datu", "Likas", "Membakut",
		"Menumbok", "Nabawan", "Pamol", "Papar", "Penampang", "Putatan", "Ranau", "Sandakan", "Semporna",
		"Sipitang", "Tambunan", "Tamparuli", "Tanjung Aru", "Tawau", "Tenghilan", "Tenom", "Tuaran"
	),
	"Sarawak" => array(
		"Asajaya", "Balingian", "Baram", "Bau", "Bekenu", "Belaga", "Belawai", "Betong", "Bintangor", "Bintulu",
		"Dalat", "Daro", "Debak", "Engkilili", "Julau", "Kabong", "Kanowit", "Kapit", "Kota Samarahan", "Kuching",
		"Lawas", "Limbang", "Lingga", "Long Lama", "Lubok Antu", "Lundu", "Lutong", "Matu", "Miri", "Mukah",
		"Nanga Medamit", "Niah", "Pusa", "Pusat Mel Miri", "Roban", "Saratok", "Sarikei", "Sebauh", "Sebuyau",
		"Serian", "Sibu", "Sibu Jaya", "Siburan", "Simunjan", "Song", "Spaoh", "Sri Aman", "Sundar", "Tatau"
	),
	"Selangor" => array(
		"Ampang", "Bandar Baru Bangi", "Bandar Puncak Alam", "Bangi", "Banting", "Batang Berjuntai",
		"Batang Kali", "Batu Caves", "Beranang", "Bukit Rotan", "Cheras", "Cyberjaya", "Dengkil", "Hulu Langat",
		"Jenjarom", "Jeram", "Kajang", "Kapar", "Kerling", "Klang", "KLIA", "Kuala Kubu Baru", "Kuala Selangor",
		"Pelabuhan Klang", "Petaling Jaya", "Puchong", "Pulau Carey", "Pulau Indah", "Pulau Ketam", "Rasa",
		"Rawang", "Sabak Bernam", "Sekinchan", "Semenyih", "Sepang", "Serdang", "Serendah", "Seri Kembangan",
		"Shah Alam", "Subang Airport", "Subang Jaya", "Sungai Ayer Tawar", "Sungai Besar", "Sungai Buloh",
		"Sungai Pelek", "Tanjong Karang", "Tanjong Sepat", "Telok Panglima Garang"
	),
	"Terengganu" => array(
		"Ajil", "Al Muktatfi Billah Shah", "Ayer Puteh", "Bukit Besi", "Bukit Payong", "Ceneh", "Chalok", "Cukai",
		"Dungun", "Jerteh", "Kampung Raja", "Kemasek", "Kerteh", "Ketengah Jaya", "Kijal", "Kuala Berang",
		"Kuala Besut", "Kuala Terengganu", "Marang", "Paka", "Permaisuri", "Sungai Tong"
	),
	"Kuala Lumpur" => array(
		"Kuala Lumpur", "Setapak"
	),
	"Labuan" => array(
		"Labuan"
	),
	"Putrajaya" => array(
		"Putrajaya"
	)
);
    return $choices;
}

function easyorder_phone_countries()
{
    static $choices=array(
	"AF" => array("Afghanistan", "93", "0"),
	"AL" => array("Albania", "355", "0"),
	"DZ" => array("Algeria", "213", "0"),
	"AS" => array("American Samoa", "1", "1"),
	"AD" => array("Andorra", "376", ""),
	"AO" => array("Angola", "244", ""),
	"AI" => array("Anguilla", "1", "1"),
	"AG" => array("Antigua and Barbuda", "1", "1"),
	"AR" => array("Argentina", "54", "0"),
	"AM" => array("Armenia", "374", "0"),
	"AW" => array("Aruba", "297", ""),
	"AC" => array("Ascension Island", "247", ""),
	"AU" => array("Australia", "61", "0"),
	"AT" => array("Austria", "43", "0"),
	"AZ" => array("Azerbaijan", "994", "0"),
	"BS" => array("Bahamas", "1", "1"),
	"BH" => array("Bahrain", "973", ""),
	"BD" => array("Bangladesh", "880", "0"),
	"BB" => array("Barbados", "1", "1"),
	"BY" => array("Belarus", "375", "8"),
	"BE" => array("Belgium", "32", "0"),
	"BZ" => array("Belize", "501", ""),
	"BJ" => array("Benin", "229", ""),
	"BM" => array("Bermuda", "1", "1"),
	"BT" => array("Bhutan", "975", ""),
	"BO" => array("Bolivia", "591", "0"),
	"BA" => array("Bosnia and Herzegovina", "387", "0"),
	"BW" => array("Botswana", "267", ""),
	"BR" => array("Brazil", "55", "0"),
	"IO" => array("British Indian Ocean Territory", "246", ""),
	"VG" => array("British Virgin Islands", "1", "1"),
	"BN" => array("Brunei", "673", ""),
	"BG" => array("Bulgaria", "359", "0"),
	"BF" => array("Burkina Faso", "226", ""),
	"BI" => array("Burundi", "257", ""),
	"KH" => array("Cambodia", "855", "0"),
	"CM" => array("Cameroon", "237", ""),
	"CA" => array("Canada", "1", "1"),
	"CV" => array("Cape Verde", "238", ""),
	"BQ" => array("Caribbean Netherlands", "599", ""),
	"KY" => array("Cayman Islands", "1", "1"),
	"CF" => array("Central African Republic", "236", ""),
	"TD" => array("Chad", "235", ""),
	"CL" => array("Chile", "56", ""),
	"CN" => array("China", "86", "0"),
	"CX" => array("Christmas Island", "61", "0"),
	"CC" => array("Cocos (Keeling) Islands", "61", "0"),
	"CO" => array("Colombia", "57", "0"),
	"KM" => array("Comoros", "269", ""),
	"CG" => array("Congo (Brazzaville)", "242", ""),
	"CD" => array("Congo (Kinshasa)", "243", "0"),
	"CK" => array("Cook Islands", "682", ""),
	"CR" => array("Costa Rica", "506", ""),
	"HR" => array("Croatia", "385", "0"),
	"CU" => array("Cuba", "53", "0"),
	"CW" => array("Curaçao", "599", ""),
	"CY" => array("Cyprus", "357", ""),
	"CZ" => array("Czech Republic", "420", ""),
	"CI" => array("Côte d'Ivoire", "225", ""),
	"DK" => array("Denmark", "45", ""),
	"DJ" => array("Djibouti", "253", ""),
	"DM" => array("Dominica", "1", "1"),
	"DO" => array("Dominican Republic", "1", "1"),
	"EC" => array("Ecuador", "593", "0"),
	"EG" => array("Egypt", "20", "0"),
	"SV" => array("El Salvador", "503", ""),
	"GQ" => array("Equatorial Guinea", "240", ""),
	"ER" => array("Eritrea", "291", "0"),
	"EE" => array("Estonia", "372", ""),
	"SZ" => array("Eswatini", "268", ""),
	"ET" => array("Ethiopia", "251", "0"),
	"FK" => array("Falkland Islands (Malvinas)", "500", ""),
	"FO" => array("Faroe Islands", "298", ""),
	"FJ" => array("Fiji", "679", ""),
	"FI" => array("Finland", "358", "0"),
	"FR" => array("France", "33", "0"),
	"GF" => array("French Guiana", "594", "0"),
	"PF" => array("French Polynesia", "689", ""),
	"GA" => array("Gabon", "241", ""),
	"GM" => array("Gambia", "220", ""),
	"GE" => array("Georgia", "995", "0"),
	"DE" => array("Germany", "49", "0"),
	"GH" => array("Ghana", "233", "0"),
	"GI" => array("Gibraltar", "350", ""),
	"GR" => array("Greece", "30", ""),
	"GL" => array("Greenland", "299", ""),
	"GD" => array("Grenada", "1", "1"),
	"GP" => array("Guadeloupe", "590", "0"),
	"GU" => array("Guam", "1", "1"),
	"GT" => array("Guatemala", "502", ""),
	"GG" => array("Guernsey", "44", "0"),
	"GN" => array("Guinea", "224", ""),
	"GW" => array("Guinea-Bissau", "245", ""),
	"GY" => array("Guyana", "592", ""),
	"HT" => array("Haiti", "509", ""),
	"HN" => array("Honduras", "504", ""),
	"HK" => array("Hong Kong SAR China", "852", ""),
	"HU" => array("Hungary", "36", "06"),
	"IS" => array("Iceland", "354", ""),
	"IN" => array("India", "91", "0"),
	"ID" => array("Indonesia", "62", "0"),
	"IR" => array("Iran", "98", "0"),
	"IQ" => array("Iraq", "964", "0"),
	"IE" => array("Ireland", "353", "0"),
	"IM" => array("Isle of Man", "44", "0"),
	"IL" => array("Israel", "972", "0"),
	"IT" => array("Italy", "39", ""),
	"JM" => array("Jamaica", "1", "1"),
	"JP" => array("Japan", "81", "0"),
	"JE" => array("Jersey", "44", "0"),
	"JO" => array("Jordan", "962", "0"),
	"KZ" => array("Kazakhstan", "7", "8"),
	"KE" => array("Kenya", "254", "0"),
	"KI" => array("Kiribati", "686", "0"),
	"XK" => array("Kosovo", "383", "0"),
	"KW" => array("Kuwait", "965", ""),
	"KG" => array("Kyrgyzstan", "996", "0"),
	"LA" => array("Laos", "856", "0"),
	"LV" => array("Latvia", "371", ""),
	"LB" => array("Lebanon", "961", "0"),
	"LS" => array("Lesotho", "266", ""),
	"LR" => array("Liberia", "231", "0"),
	"LY" => array("Libya", "218", "0"),
	"LI" => array("Liechtenstein", "423", "0"),
	"LT" => array("Lithuania", "370", "0"),
	"LU" => array("Luxembourg", "352", ""),
	"MO" => array("Macao SAR China", "853", ""),
	"MG" => array("Madagascar", "261", "0"),
	"MW" => array("Malawi", "265", "0"),
	"MY" => array("Malaysia", "60", "0"),
	"MV" => array("Maldives", "960", ""),
	"ML" => array("Mali", "223", ""),
	"MT" => array("Malta", "356", ""),
	"MH" => array("Marshall Islands", "692", "1"),
	"MQ" => array("Martinique", "596", "0"),
	"MR" => array("Mauritania", "222", ""),
	"MU" => array("Mauritius", "230", ""),
	"YT" => array("Mayotte", "262", "0"),
	"MX" => array("Mexico", "52", ""),
	"FM" => array("Micronesia", "691", ""),
	"MD" => array("Moldova", "373", "0"),
	"MC" => array("Monaco", "377", "0"),
	"MN" => array("Mongolia", "976", "0"),
	"ME" => array("Montenegro", "382", "0"),
	"MS" => array("Montserrat", "1", "1"),
	"MA" => array("Morocco", "212", "0"),
	"MZ" => array("Mozambique", "258", ""),
	"MM" => array("Myanmar (Burma)", "95", "0"),
	"NA" => array("Namibia", "264", "0"),
	"NR" => array("Nauru", "674", ""),
	"NP" => array("Nepal", "977", "0"),
	"NL" => array("Netherlands", "31", "0"),
	"NC" => array("New Caledonia", "687", ""),
	"NZ" => array("New Zealand", "64", "0"),
	"NI" => array("Nicaragua", "505", ""),
	"NE" => array("Niger", "227", ""),
	"NG" => array("Nigeria", "234", "0"),
	"NU" => array("Niue", "683", ""),
	"NF" => array("Norfolk Island", "672", ""),
	"KP" => array("North Korea", "850", "0"),
	"MK" => array("North Macedonia", "389", "0"),
	"MP" => array("Northern Mariana Islands", "1", "1"),
	"NO" => array("Norway", "47", ""),
	"OM" => array("Oman", "968", ""),
	"PK" => array("Pakistan", "92", "0"),
	"PW" => array("Palau", "680", ""),
	"PS" => array("Palestinian Territories", "970", "0"),
	"PA" => array("Panama", "507", ""),
	"PG" => array("Papua New Guinea", "675", ""),
	"PY" => array("Paraguay", "595", "0"),
	"PE" => array("Peru", "51", "0"),
	"PH" => array("Philippines", "63", "0"),
	"PL" => array("Poland", "48", ""),
	"PT" => array("Portugal", "351", ""),
	"PR" => array("Puerto Rico", "1", "1"),
	"QA" => array("Qatar", "974", ""),
	"RO" => array("Romania", "40", "0"),
	"RU" => array("Russia", "7", "8"),
	"RW" => array("Rwanda", "250", "0"),
	"RE" => array("Réunion", "262", "0"),
	"WS" => array("Samoa", "685", ""),
	"SM" => array("San Marino", "378", ""),
	"SA" => array("Saudi Arabia", "966", "0"),
	"SN" => array("Senegal", "221", ""),
	"RS" => array("Serbia", "381", "0"),
	"SC" => array("Seychelles", "248", ""),
	"SL" => array("Sierra Leone", "232", "0"),
	"SG" => array("Singapore", "65", ""),
	"SX" => array("Sint Maarten", "1", "1"),
	"SK" => array("Slovakia", "421", "0"),
	"SI" => array("Slovenia", "386", "0"),
	"SB" => array("Solomon Islands", "677", ""),
	"SO" => array("Somalia", "252", "0"),
	"ZA" => array("South Africa", "27", "0"),
	"KR" => array("South Korea", "82", "0"),
	"SS" => array("South Sudan", "211", "0"),
	"ES" => array("Spain", "34", ""),
	"LK" => array("Sri Lanka", "94", "0"),
	"BL" => array("St. Barthélemy", "590", "0"),
	"SH" => array("St. Helena", "290", ""),
	"KN" => array("St. Kitts & Nevis", "1", "1"),
	"LC" => array("St. Lucia", "1", "1"),
	"MF" => array("St. Martin", "590", "0"),
	"PM" => array("St. Pierre & Miquelon", "508", "0"),
	"VC" => array("St. Vincent & Grenadines", "1", "1"),
	"SD" => array("Sudan", "249", "0"),
	"SR" => array("Suriname", "597", ""),
	"SJ" => array("Svalbard & Jan Mayen", "47", ""),
	"SE" => array("Sweden", "46", "0"),
	"CH" => array("Switzerland", "41", "0"),
	"SY" => array("Syria", "963", "0"),
	"ST" => array("São Tomé & Príncipe", "239", ""),
	"TW" => array("Taiwan", "886", "0"),
	"TJ" => array("Tajikistan", "992", ""),
	"TZ" => array("Tanzania", "255", "0"),
	"TH" => array("Thailand", "66", "0"),
	"TL" => array("Timor-Leste", "670", ""),
	"TG" => array("Togo", "228", ""),
	"TK" => array("Tokelau", "690", ""),
	"TO" => array("Tonga", "676", ""),
	"TT" => array("Trinidad & Tobago", "1", "1"),
	"TN" => array("Tunisia", "216", ""),
	"TR" => array("Turkey", "90", "0"),
	"TM" => array("Turkmenistan", "993", "8"),
	"TC" => array("Turks & Caicos Islands", "1", "1"),
	"TV" => array("Tuvalu", "688", ""),
	"VI" => array("U.S. Virgin Islands", "1", "1"),
	"UG" => array("Uganda", "256", "0"),
	"UA" => array("Ukraine", "380", "0"),
	"AE" => array("United Arab Emirates", "971", "0"),
	"GB" => array("United Kingdom", "44", "0"),
	"US" => array("United States", "1", "1"),
	"UY" => array("Uruguay", "598", "0"),
	"UZ" => array("Uzbekistan", "998", ""),
	"VU" => array("Vanuatu", "678", ""),
	"VA" => array("Vatican City", "39", ""),
	"VE" => array("Venezuela", "58", "0"),
	"VN" => array("Vietnam", "84", "0"),
	"WF" => array("Wallis & Futuna", "681", ""),
	"EH" => array("Western Sahara", "212", "0"),
	"YE" => array("Yemen", "967", "0"),
	"ZM" => array("Zambia", "260", "0"),
	"ZW" => array("Zimbabwe", "263", "0"),
	"AX" => array("Åland Islands", "358", "0")
);
    return $choices;
}

function easyorder_account_h($value)
{
    return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

// The same national-prefix handling and storage format used by Sign Up.
function easyorder_account_phone($country,$value)
{
    $countries=easyorder_phone_countries();
    if(!is_string($country) || !isset($countries[$country]) || !is_string($value) || strlen($value)>32) return "";
    $phone=preg_replace('/[\s().-]+/',"",trim($value));
    if(!preg_match('/^\+?[0-9]+$/D',$phone)) return "";
    $dial=$countries[$country][1];$prefix=$countries[$country][2];
    if(substr($phone,0,1)==="+" || substr($phone,0,2)==="00")
    {
        $digits=substr($phone,0,1)==="+" ? substr($phone,1) : substr($phone,2);
        if(substr($digits,0,strlen($dial))!==$dial) return "";
        $national=substr($digits,strlen($dial));
    }
    else
    {
        $national=$phone;
        if($prefix!=="" && substr($national,0,strlen($prefix))===$prefix && ($prefix!=="1" || strlen($national)===11))
            $national=substr($national,strlen($prefix));
    }
    $number=$dial.$national;
    return preg_match('/^[0-9]{4,}$/D',$national) && preg_match('/^[1-9][0-9]{6,14}$/D',$number) ? $number : "";
}

// Decode existing international digits for editing; older local numbers are Malaysian.
function easyorder_account_phone_parts($value)
{
    $digits=preg_replace('/[\s().-]+/',"",trim((string)$value));
    if(substr($digits,0,1)==="+") $digits=substr($digits,1);
    elseif(substr($digits,0,2)==="00") $digits=substr($digits,2);
    elseif(substr($digits,0,1)==="0") return array("country"=>"MY","national"=>substr($digits,1));
    $countries=easyorder_phone_countries();
    $preferred=array("MY","SG","CN","ID","TH","BN","PH","IN","GB","US","CA","AU","FI","FR","IT","NO");
    $order=array_values(array_unique(array_merge($preferred,array_keys($countries))));
    // Longer calling codes win; shared calling codes keep a stable primary region.
    usort($order,function($a,$b) use ($countries,$order) {
        $difference=strlen($countries[$b][1])-strlen($countries[$a][1]);
        return $difference ?: array_search($a,$order,true)-array_search($b,$order,true);
    });
    foreach($order as $country)
    {
        $dial=$countries[$country][1];
        if(substr($digits,0,strlen($dial))===$dial && strlen($digits)-strlen($dial)>=4)
            return array("country"=>$country,"national"=>substr($digits,strlen($dial)));
    }
    return array("country"=>"MY","national"=>(string)$value);
}

function easyorder_account_city_valid($state,$city)
{
    $choices=easyorder_cities_by_state();
    return isset($choices[$state]) && in_array($city,$choices[$state],true);
}

function easyorder_render_city_options($state,$city)
{
    echo '<option value="">Select your city</option>';
    foreach(easyorder_cities_by_state() as $region=>$names)
    {
        echo '<optgroup label="'.easyorder_account_h($region).'">';
        // Keep a previously saved locality editable without silently erasing it.
        if($region===$state && $city!=="" && !in_array($city,$names,true)) $names[]=$city;
        foreach($names as $name) echo '<option value="'.easyorder_account_h($name).'"'.($region===$state && $name===$city ? ' selected' : '').'>'.easyorder_account_h($name).'</option>';
        echo '</optgroup>';
    }
}

function easyorder_render_phone_control($id,$name,$country_name,$parts,$error_id="",$invalid=false)
{
    $h="easyorder_account_h";
    $countries=easyorder_phone_countries();
    $preferred=array("MY","SG","CN","ID","TH","BN","PH","IN","GB","US");
    $picker=$id."-country-picker";
    $aria=$invalid ? ' aria-invalid="true"' : '';
    if($error_id!=="") $aria.=' aria-describedby="'.$h($error_id).'"';
    ?>
    <div class="eo-account-phone" data-phone-control>
        <div class="eo-phone-country">
            <select id="<?php echo $h($id); ?>-country" name="<?php echo $h($country_name); ?>" data-phone-country aria-label="Phone country or region" autocomplete="off" required<?php echo $aria; ?>>
                <option value="">Country / region</option>
                <?php foreach(array("Frequently selected"=>$preferred,"All countries and regions"=>array_diff(array_keys($countries),$preferred)) as $group=>$codes): ?>
                <optgroup label="<?php echo $h($group); ?>">
                <?php foreach($codes as $code): $details=$countries[$code]; ?>
                    <option value="<?php echo $h($code); ?>" data-dial="<?php echo $h($details[1]); ?>" data-prefix="<?php echo $h($details[2]); ?>"<?php if($parts["country"]===$code) echo " selected"; ?>><?php echo $h($details[0]." (+".$details[1].")"); ?></option>
                <?php endforeach; ?>
                </optgroup>
                <?php endforeach; ?>
            </select>
            <button class="eo-phone-trigger" type="button" data-phone-trigger aria-label="Phone country or region" aria-haspopup="dialog" aria-controls="<?php echo $h($picker); ?>" aria-expanded="false" hidden><span class="eo-phone-code" aria-hidden="true"><strong></strong><span></span></span></button>
        </div>
        <input type="tel" id="<?php echo $h($id); ?>" name="<?php echo $h($name); ?>" data-phone-number autocomplete="tel-national" inputmode="tel" minlength="4" maxlength="32" required placeholder="e.g. 123456789" value="<?php echo $h($parts["national"]); ?>"<?php echo $aria; ?>>
        <div id="<?php echo $h($picker); ?>" class="eo-phone-picker" popover="auto" role="dialog" aria-labelledby="<?php echo $h($picker); ?>-title" hidden>
            <div class="eo-phone-picker-header"><div><h2 id="<?php echo $h($picker); ?>-title">Phone country</h2><p>Select your calling code</p></div><button type="button" class="eo-phone-picker-close" aria-label="Close country selection" tabindex="-1"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>
            <div class="eo-country-search-wrap"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg><input class="eo-country-search" type="search" placeholder="Search country or code" autocomplete="off" maxlength="80" aria-label="Search countries or calling codes" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo $h($picker); ?>-list"></div>
            <div id="<?php echo $h($picker); ?>-list" class="eo-country-list" role="listbox" aria-label="Countries and calling codes"></div>
            <p class="eo-country-empty" role="status" hidden>No countries found.</p>
        </div>
    </div>
    <?php
}
