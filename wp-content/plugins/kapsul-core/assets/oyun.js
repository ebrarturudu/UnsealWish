( function () {
	'use strict';

	/* ---------- Ortak ---------- */

	// localStorage kapalı olabilir; o zaman yalnızca hatırlama özelliği çalışmaz.
	function oku( ad ) {
		try {
			return JSON.parse( window.localStorage.getItem( ad ) ) || {};
		} catch ( hata ) {
			return {};
		}
	}

	function sakla( ad, slug, deger ) {
		try {
			const kayitlar = oku( ad );
			kayitlar[ slug ] = deger;
			window.localStorage.setItem( ad, JSON.stringify( kayitlar ) );
		} catch ( hata ) {
			// Kaydedilemezse akış sürer.
		}
	}

	async function istek( adres, veri, basliklar ) {
		const genel = 'Sunucuya ulaşılamadı. Sayfayı yenileyip tekrar dene.';
		let yanit;
		let govde;
		try {
			yanit = await fetch( adres, veri ? {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( veri ),
			} : { headers: basliklar } );
			govde = await yanit.json();
		} catch ( hata ) {
			throw new Error( genel );
		}
		if ( ! yanit.ok ) {
			// Yalnızca eklentinin kendi Türkçe mesajlarını göster.
			throw new Error( String( govde.code ).startsWith( 'kapsul_' ) ? govde.message : genel );
		}
		return govde;
	}

	function oge( etiket, sinif, metin ) {
		const el = document.createElement( etiket );
		el.className = sinif || '';
		el.textContent = metin || '';
		return el;
	}

	function hareketAzaltilsin() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function konfeti() {
		const kutu = oge( 'div', 'ko-konfeti' );
		const renkler = [ '#f48fb1', '#ffd166', '#8fd3c8', '#b39ddb', '#8a3f74' ];
		kutu.setAttribute( 'aria-hidden', 'true' );
		for ( let i = 0; i < 40; i++ ) {
			const parca = oge( 'span' );
			parca.style.left = Math.random() * 100 + '%';
			parca.style.background = renkler[ i % renkler.length ];
			parca.style.animationDelay = Math.random() * 0.6 + 's';
			kutu.append( parca );
		}
		document.body.append( kutu );
		window.setTimeout( function () {
			kutu.remove();
		}, 3200 );
	}

	// Evet / Hayır'lı soru kartı. Radyo adları karta özel olmalı.
	let kartNo = 0;
	function soruKarti( metin ) {
		const kart = oge( 'fieldset', 'ko-soru' );
		const ad = 'ko-soru-' + ( ++kartNo );
		kart.append( oge( 'legend', '', metin ) );
		[ [ 'Evet', '1' ], [ 'Hayır', '0' ] ].forEach( function ( secenek ) {
			const etiket = oge( 'label' );
			const radyo = oge( 'input' );
			radyo.type = 'radio';
			radyo.name = ad;
			radyo.value = secenek[ 1 ];
			radyo.required = true;
			etiket.append( radyo, oge( 'span', '', secenek[ 0 ] ) );
			kart.append( etiket );
		} );
		return kart;
	}

	// Gönderirken düğmeyi kapatır, hatayı formun altında gösterir, başarıda formu temizler.
	function gonderimiBagla( form, gonder ) {
		const dugme = form.querySelector( '[type="submit"]' );
		const hata = form.querySelector( '.ko-hata' );
		form.addEventListener( 'submit', async function ( olay ) {
			olay.preventDefault();
			hata.textContent = '';
			dugme.disabled = true;
			try {
				await gonder();
				form.reset();
			} catch ( sorun ) {
				hata.textContent = sorun.message;
			}
			dugme.disabled = false;
		} );
	}

	function formuBagla( kok, gonder ) {
		const form = kok.querySelector( '.ko-form' );
		gonderimiBagla( form, function () {
			return gonder( {
				takma_ad: form.querySelector( '.ko-ad' ).value.trim(),
				cevaplar: Array.from( form.querySelectorAll( '.ko-soru input:checked' ), function ( secili ) {
					return secili.value === '1';
				} ),
				web: form.querySelector( '.ko-web' ).value,
			} );
		} );
	}

	/* ---------- [kapsul_olustur] ---------- */

	function olustur( kok ) {
		const bul = kok.querySelector.bind( kok );
		const formBolumu = bul( '.ko-form-bolumu' );
		const sonuc = bul( '.ko-sonuc' );
		const link = bul( '.ko-link' );
		const durum = bul( '.ko-durum' );

		function goster( slug, anahtar ) {
			const adres = new URL( kok.dataset.oyna );
			adres.searchParams.set( 'k', slug );
			link.value = adres.href;
			bul( '.ko-git' ).href = adres.href;
			bul( '.ko-anahtar' ).value = anahtar;
			durum.textContent = '';
			formBolumu.hidden = true;
			sonuc.hidden = false;
		}

		const havuz = JSON.parse( bul( '.ko-veri' ).textContent );
		const metinler = Object.assign( {}, ...havuz.gruplar.map( function ( grup ) {
			return grup.sorular;
		} ) );
		const sorular = havuz.varsayilan.slice();
		const kartlar = bul( '.ko-sorular' );
		const secici = bul( '.ko-secici' );
		const ozelGirdi = bul( '.ko-ozel' );
		let degisen = 0;

		function ozelMi( soru ) {
			return soru.startsWith( 'ozel:' );
		}

		function kartOlustur( soru, i ) {
			const kart = soruKarti( i + 1 + '. ' + ( ozelMi( soru ) ? soru.slice( 5 ) : metinler[ soru ] ) );
			const degistir = oge( 'button', 'ko-degistir', 'Soruyu değiştir' );
			degistir.type = 'button';
			degistir.setAttribute( 'aria-label', i + 1 + '. soruyu değiştir' );
			degistir.addEventListener( 'click', function () {
				seciciyiAc( i );
			} );
			kart.append( degistir );
			return kart;
		}

		function seciciyiAc( i ) {
			degisen = i;
			const ozelDolu = ! ozelMi( sorular[ i ] ) && sorular.filter( ozelMi ).length >= havuz.ozelSinir;
			ozelGirdi.value = ozelMi( sorular[ i ] ) ? sorular[ i ].slice( 5 ) : '';
			ozelGirdi.disabled = ozelDolu;
			bul( '.ko-ozel-form button' ).disabled = ozelDolu;
			ozelNotu( ozelDolu ? 'En fazla ' + havuz.ozelSinir + ' soruyu kendin yazabilirsin.' : 'Arkadaşının okuyacağı gibi yaz.' );
			bul( '.ko-havuz' ).replaceChildren( ...havuz.gruplar.map( function ( grup ) {
				const bolum = oge( 'section' );
				bolum.append( oge( 'h3', '', grup.ad ) );
				Object.keys( grup.sorular ).forEach( function ( anahtar ) {
					if ( sorular.includes( anahtar ) ) {
						return;
					}
					const secenek = oge( 'button', 'ko-secenek', grup.sorular[ anahtar ] );
					secenek.type = 'button';
					secenek.addEventListener( 'click', function () {
						soruyuDegistir( anahtar );
					} );
					bolum.append( secenek );
				} );
				return bolum;
			} ) );
			secici.showModal();
			secici.scrollTop = 0;
		}

		function ozelNotu( metin ) {
			bul( '.ko-ozel-not' ).textContent = metin;
		}

		function soruyuDegistir( soru ) {
			sorular[ degisen ] = soru;
			kartlar.children[ degisen ].replaceWith( kartOlustur( soru, degisen ) );
			secici.close();
			kartlar.children[ degisen ].querySelector( 'input' ).focus();
		}

		bul( '.ko-ozel-form' ).addEventListener( 'submit', function ( olay ) {
			olay.preventDefault();
			const soru = 'ozel:' + ozelGirdi.value.replace( /\s+/g, ' ' ).trim();
			if ( soru === 'ozel:' ) {
				ozelNotu( 'Önce sorunu yaz.' );
			} else if ( soru !== sorular[ degisen ] && sorular.includes( soru ) ) {
				ozelNotu( 'Bu soruyu zaten ekledin.' );
			} else {
				soruyuDegistir( soru );
			}
		} );
		bul( '.ko-vazgec' ).addEventListener( 'click', function () {
			secici.close();
		} );
		kartlar.append( ...sorular.map( kartOlustur ) );

		formuBagla( kok, async function ( veri ) {
			veri.sorular = sorular;
			const kapsul = await istek( kok.dataset.api, veri );
			sakla( 'kapsul-sahip', kapsul.slug, kapsul.sahip_anahtari );
			goster( kapsul.slug, kapsul.sahip_anahtari );
			sonuc.classList.add( 'ko-kilitleniyor' );
			bul( '.ko-baslik' ).focus( { preventScroll: true } );
			bul( '.ko-kapsul' ).scrollIntoView( { block: 'center' } );
		} );

		kok.querySelectorAll( '.ko-kopyala' ).forEach( function ( dugme ) {
			dugme.addEventListener( 'click', async function () {
				const kaynak = bul( dugme.dataset.kaynak );
				let tamam = true;
				try {
					await navigator.clipboard.writeText( kaynak.value );
				} catch ( hata ) {
					// HTTPS olmayan yerel sitede pano API'si yoktur.
					kaynak.select();
					tamam = document.execCommand( 'copy' );
				}
				durum.textContent = tamam ? 'Kopyalandı.' : 'Kopyalanamadı; metni seçip elle kopyala.';
			} );
		} );

		const paylas = bul( '.ko-paylas' );
		paylas.hidden = ! navigator.share;
		paylas.addEventListener( 'click', function () {
			navigator.share( {
				title: '2027 Tahmin Kapsülü',
				text: '2027’de neler yapacağımı tahmin edebilir misin?',
				url: link.value,
			} ).catch( function () {
				// Kullanıcı vazgeçti.
			} );
		} );

		bul( '.ko-yeni' ).addEventListener( 'click', function () {
			sonuc.hidden = true;
			sonuc.classList.remove( 'ko-kilitleniyor' );
			formBolumu.hidden = false;
			bul( '.ko-ad' ).focus();
		} );

		// Bu tarayıcıda açılan son kapsülü geri getir.
		const son = Object.entries( oku( 'kapsul-sahip' ) ).pop();
		if ( son ) {
			goster( son[ 0 ], son[ 1 ] );
		} else {
			formBolumu.hidden = false;
		}
	}

	/* ---------- [kapsul_oyna] ---------- */

	async function oyna( kok ) {
		const bul = kok.querySelector.bind( kok );
		const formBolumu = bul( '.ko-form-bolumu' );
		const baslik = bul( '.ko-baslik' );
		const durum = bul( '.ko-durum' );
		const slug = new URLSearchParams( window.location.search ).get( 'k' ) || '';
		const adres = kok.dataset.api + '/' + slug;
		const notBolumu = bul( '.ko-not-bolumu' );
		const notFormu = bul( '.ko-not-formu' );
		const notDurumu = bul( '.ko-not-durum' );
		const sahipKutusu = bul( '.ko-sahip' );
		let kapsul;
		let sahipAnahtari = '';

		if ( ! /^[a-f0-9]{16}$/.test( slug ) ) {
			durum.textContent = 'Bu link eksik ya da hatalı. Arkadaşından linki yeniden iste.';
			return;
		}

		function siralamayiYaz( siralama ) {
			bul( '.ko-siralama' ).hidden = false;
			bul( '.ko-bos' ).hidden = siralama.length > 0;
			bul( '.ko-liste' ).replaceChildren( ...siralama.map( function ( kisi, i ) {
				const satir = document.createElement( 'li' );
				const ad = document.createElement( 'span' );
				const puan = document.createElement( 'strong' );
				ad.textContent = i + 1 + '. ' + kisi.takma_ad;
				puan.textContent = kisi.puan + '/10';
				satir.append( ad, puan );
				return satir;
			} ) );
		}

		function puaniYaz( puan, canli ) {
			const gosterge = bul( '.ko-puan' );
			let sayi = canli && ! hareketAzaltilsin() ? 0 : puan;
			gosterge.hidden = false;
			( function say() {
				gosterge.textContent = sayi + '/10';
				if ( sayi < puan ) {
					sayi++;
					window.setTimeout( say, 140 );
					return;
				}
				// Ekran okuyucu ara sayıları değil, yalnızca sonucu duyar.
				durum.textContent = 'Tahmin uyumun: 10’da ' + puan;
				if ( canli && puan >= 8 && ! hareketAzaltilsin() ) {
					konfeti();
				}
			}() );
		}

		function notlariOku( anahtar ) {
			return istek( adres + '/notlar', null, { 'X-Kapsul-Anahtar': anahtar } );
		}

		function notlariYaz( veri ) {
			bul( '.ko-notlar' ).hidden = false;
			bul( '.ko-not-ozeti' ).textContent = veri.notlar
				? ( veri.sayi ? 'Kilit açıldı! İşte sana bırakılan notlar:' : 'Kilit açıldı ama içeride not yok.' )
				: ( veri.sayi ? 'Kapsülde ' + veri.sayi + ' not kilitli.' : 'Kapsülde henüz not yok.' ) + ' Açılmasına ' + veri.kalan_gun + ' gün var.';
			bul( '.ko-not-listesi' ).replaceChildren( ...( veri.notlar || [] ).map( function ( not ) {
				const satir = oge( 'li' );
				satir.append( oge( 'strong', '', not.yazan ), oge( 'p', '', not.metin ) );
				return satir;
			} ) );
		}

		function notFormunuAc( metin ) {
			bul( '.ko-not-baslik' ).textContent = metin;
			bul( '.ko-yazan-alani' ).hidden = !! sahipAnahtari;
			bul( '.ko-yazan' ).required = ! sahipAnahtari;
			notBolumu.hidden = kapsul.notlar_acik;
		}

		function arkadasNotunuAc( ad ) {
			notFormunuAc( 'Gelecekteki ' + kapsul.takma_ad + ' için bir not bırak' );
			bul( '.ko-yazan' ).value = ad;
			if ( oku( 'kapsul-not' )[ slug ] ) {
				notFormu.hidden = true;
				notDurumu.textContent = 'Notun kilitlendi. 31 Aralık 2027’de açılacak.';
			}
		}

		function sahibiGoster( anahtar ) {
			sahipAnahtari = anahtar;
			bul( '.ko-puan' ).hidden = true;
			formBolumu.hidden = true;
			sahipKutusu.hidden = true;
			notFormu.hidden = false;
			notDurumu.textContent = '';
			durum.textContent = 'Bu senin kapsülün. Tahminler geldikçe sıralama burada görünür.';
			notFormunuAc( 'Gelecekteki kendine not yaz' );
		}

		async function notlariYenile() {
			try {
				notlariYaz( await notlariOku( sahipAnahtari ) );
			} catch ( sorun ) {
				bul( '.ko-notlar' ).hidden = false;
				bul( '.ko-not-ozeti' ).textContent = sorun.message;
			}
		}

		durum.textContent = 'Kapsül yükleniyor…';
		try {
			kapsul = await istek( adres );
			baslik.textContent = kapsul.takma_ad + ' 2027’de neler yapacak?';
			baslik.hidden = false;
			durum.textContent = '';
			bul( '.ko-sorular' ).append( ...kapsul.sorular.map( function ( soru, i ) {
				return soruKarti( i + 1 + '. ' + soru );
			} ) );
			siralamayiYaz( kapsul.siralama );
		} catch ( sorun ) {
			durum.textContent = sorun.message;
			return;
		}

		const puan = oku( 'kapsul-tahmin' )[ slug ];
		const kayitliAnahtar = oku( 'kapsul-sahip' )[ slug ];
		sahipKutusu.hidden = false;
		if ( kayitliAnahtar ) {
			sahibiGoster( kayitliAnahtar );
			notlariYenile();
		} else if ( puan !== undefined ) {
			puaniYaz( puan );
			arkadasNotunuAc( '' );
		} else {
			formBolumu.hidden = false;
		}

		formuBagla( kok, async function ( veri ) {
			const sonuc = await istek( adres + '/tahmin', veri );
			sakla( 'kapsul-tahmin', slug, sonuc.puan );
			formBolumu.hidden = true;
			siralamayiYaz( sonuc.siralama );
			puaniYaz( sonuc.puan, true );
			arkadasNotunuAc( veri.takma_ad );
			baslik.focus();
		} );

		gonderimiBagla( notFormu, async function () {
			notDurumu.textContent = '';
			await istek( adres + '/not', {
				takma_ad: sahipAnahtari ? kapsul.takma_ad : bul( '.ko-yazan' ).value.trim(),
				metin: bul( '.ko-metin' ).value,
				web: notFormu.querySelector( '.ko-web' ).value,
			} );
			if ( sahipAnahtari ) {
				notDurumu.textContent = 'Notun kilitlendi. 31 Aralık 2027’de açılacak.';
				notlariYenile();
			} else {
				sakla( 'kapsul-not', slug, true );
				arkadasNotunuAc( '' );
			}
		} );

		gonderimiBagla( bul( '.ko-sahip-formu' ), async function () {
			const anahtar = bul( '.ko-sahip-anahtari' ).value.trim();
			const notlar = await notlariOku( anahtar );
			sakla( 'kapsul-sahip', slug, anahtar );
			sahibiGoster( anahtar );
			notlariYaz( notlar );
			baslik.focus();
		} );
	}

	document.querySelectorAll( '[data-kapsul="olustur"]' ).forEach( olustur );
	document.querySelectorAll( '[data-kapsul="oyna"]' ).forEach( oyna );
}() );
