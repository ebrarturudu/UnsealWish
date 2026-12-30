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

	async function istek( adres, veri ) {
		const genel = 'Sunucuya ulaşılamadı. Sayfayı yenileyip tekrar dene.';
		let yanit;
		let govde;
		try {
			yanit = await fetch( adres, veri && {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( veri ),
			} );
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

	function formuBagla( kok, gonder ) {
		const form = kok.querySelector( '.ko-form' );
		const dugme = form.querySelector( '[type="submit"]' );
		const hata = form.querySelector( '.ko-hata' );
		form.addEventListener( 'submit', async function ( olay ) {
			olay.preventDefault();
			hata.textContent = '';
			dugme.disabled = true;
			try {
				await gonder( {
					takma_ad: form.querySelector( '.ko-ad' ).value.trim(),
					cevaplar: Array.from( form.querySelectorAll( '.ko-soru input:checked' ), function ( secili ) {
						return secili.value === '1';
					} ),
					web: form.querySelector( '.ko-web' ).value,
				} );
				form.reset();
			} catch ( sorun ) {
				hata.textContent = sorun.message;
			}
			dugme.disabled = false;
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

		formuBagla( kok, async function ( veri ) {
			const kapsul = await istek( kok.dataset.api, veri );
			sakla( 'kapsul-sahip', kapsul.slug, kapsul.sahip_anahtari );
			goster( kapsul.slug, kapsul.sahip_anahtari );
			bul( '.ko-baslik' ).focus();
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

		function puaniYaz( puan ) {
			durum.textContent = 'Tahmin uyumun: 10’da ' + puan;
		}

		durum.textContent = 'Kapsül yükleniyor…';
		try {
			const kapsul = await istek( adres );
			baslik.textContent = kapsul.takma_ad + ' 2027’de neler yapacak?';
			baslik.hidden = false;
			durum.textContent = '';
			siralamayiYaz( kapsul.siralama );
		} catch ( sorun ) {
			durum.textContent = sorun.message;
			return;
		}

		const puan = oku( 'kapsul-tahmin' )[ slug ];
		if ( oku( 'kapsul-sahip' )[ slug ] ) {
			durum.textContent = 'Bu senin kapsülün. Tahminler geldikçe sıralama burada görünür.';
		} else if ( puan !== undefined ) {
			puaniYaz( puan );
		} else {
			formBolumu.hidden = false;
		}

		formuBagla( kok, async function ( veri ) {
			const sonuc = await istek( adres + '/tahmin', veri );
			sakla( 'kapsul-tahmin', slug, sonuc.puan );
			formBolumu.hidden = true;
			siralamayiYaz( sonuc.siralama );
			puaniYaz( sonuc.puan );
			baslik.focus();
		} );
	}

	document.querySelectorAll( '[data-kapsul="olustur"]' ).forEach( olustur );
	document.querySelectorAll( '[data-kapsul="oyna"]' ).forEach( oyna );
}() );
