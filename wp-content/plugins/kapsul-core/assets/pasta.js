( function () {
	'use strict';

	const EN_FAZLA = 12;
	const EN_UZUN = 80;
	const RENKLER = [ '#f9b8cf', '#bfe3d0', '#cfe3f5', '#ffe3a3', '#dccbf2', '#ffcdb2' ];
	const BASLIKLAR = {
		basardim: '2026’da başardıklarım',
		basaramadim: '2026’da başaramadıklarım',
	};
	const KUTLAMA = {
		basardim: 'Bravo sana! Hepsi kutlanmayı hak ediyor.',
		basaramadim: 'Hepsi söndü gitti. 2027 yepyeni bir sayfa!',
	};

	function oge( etiket, sinif, metin ) {
		const el = document.createElement( etiket );
		if ( sinif ) {
			el.className = sinif;
		}
		if ( metin !== undefined ) {
			el.textContent = metin;
		}
		return el;
	}

	/* ---------- Görsel ---------- */

	function kutu( c, x, y, en, boy, r, renk ) {
		c.beginPath();
		c.moveTo( x + r, y );
		c.arcTo( x + en, y, x + en, y + boy, r );
		c.arcTo( x + en, y + boy, x, y + boy, r );
		c.arcTo( x, y + boy, x, y, r );
		c.arcTo( x, y, x + en, y, r );
		c.closePath();
		c.fillStyle = renk;
		c.fill();
	}

	function satirlaraBol( c, metin, en ) {
		const satirlar = [];
		let satir = '';
		metin.split( ' ' ).forEach( function ( kelime ) {
			const aday = satir ? satir + ' ' + kelime : kelime;
			if ( c.measureText( aday ).width <= en ) {
				satir = aday;
				return;
			}
			if ( satir ) {
				satirlar.push( satir );
			}
			satir = '';
			// Tek başına sığmayan kelimeyi harf harf böl.
			Array.from( kelime ).forEach( function ( harf ) {
				if ( satir && c.measureText( satir + harf ).width > en ) {
					satirlar.push( satir );
					satir = '';
				}
				satir += harf;
			} );
		} );
		satirlar.push( satir );
		return satirlar;
	}

	function gorselCiz( mod, maddeler ) {
		const tuval = document.createElement( 'canvas' );
		const c = tuval.getContext( '2d' );
		const yaziTipi = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
		tuval.width = 1080;
		tuval.height = 1350;

		const zemin = c.createLinearGradient( 0, 0, 0, 1350 );
		zemin.addColorStop( 0, '#fde8f0' );
		zemin.addColorStop( 1, '#fff6f1' );
		c.fillStyle = zemin;
		c.fillRect( 0, 0, 1080, 1350 );

		c.textAlign = 'center';
		c.textBaseline = 'middle';
		c.fillStyle = '#4a3550';
		c.font = '800 60px ' + yaziTipi;
		c.fillText( BASLIKLAR[ mod ], 540, 100, 960 );

		// Sönmüş, dumanı tüten mumlar.
		const aralik = 48;
		const ilk = 540 - ( ( maddeler.length - 1 ) * aralik ) / 2;
		maddeler.forEach( function ( madde, i ) {
			const x = ilk + i * aralik;
			c.beginPath();
			c.moveTo( x, 226 );
			c.bezierCurveTo( x - 14, 210, x + 14, 196, x, 178 );
			c.strokeStyle = '#b9adbd';
			c.lineWidth = 4;
			c.lineCap = 'round';
			c.stroke();
			kutu( c, x - 15, 235, 30, 90, 7, RENKLER[ i % RENKLER.length ] );
			c.fillStyle = '#4a3550';
			c.font = '700 20px ' + yaziTipi;
			c.fillText( String( i + 1 ), x, 272 );
		} );

		// Pasta, krema ve tabak.
		kutu( c, 230, 320, 620, 180, 24, '#ffd9b8' );
		c.fillStyle = '#fff6f1';
		c.fillRect( 230, 435, 620, 16 );
		kutu( c, 218, 304, 644, 60, 28, '#f9b8cf' );
		for ( let x = 248; x <= 832; x += 73 ) {
			c.beginPath();
			c.arc( x, 358, 28, 0, Math.PI * 2 );
			c.fillStyle = '#f9b8cf';
			c.fill();
		}
		kutu( c, 190, 498, 700, 24, 12, '#cfe3f5' );

		// Liste: karta sığana kadar yazıyı küçült.
		kutu( c, 60, 570, 960, 670, 40, '#ffffff' );
		let boyut = 40;
		let bloklar;
		let yukseklik;
		do {
			boyut -= 1;
			c.font = '500 ' + boyut + 'px ' + yaziTipi;
			bloklar = maddeler.map( function ( madde, i ) {
				return satirlaraBol( c, i + 1 + '. ' + madde.metin, 860 );
			} );
			yukseklik = bloklar.reduce( function ( toplam, blok ) {
				return toplam + blok.length * boyut * 1.3 + boyut * 0.5;
			}, -boyut * 0.5 );
		} while ( yukseklik > 610 && boyut > 14 );

		c.textAlign = 'left';
		c.fillStyle = '#4a3550';
		let y = 905 - yukseklik / 2;
		bloklar.forEach( function ( blok ) {
			blok.forEach( function ( satir ) {
				c.fillText( satir, 110, y + boyut * 0.65 );
				y += boyut * 1.3;
			} );
			y += boyut * 0.5;
		} );

		c.textAlign = 'center';
		c.fillStyle = '#8a3f74';
		c.font = '700 32px ' + yaziTipi;
		c.fillText( 'Hoş geldin 2027 · ' + window.location.hostname, 540, 1295, 960 );
		return tuval;
	}

	/* ---------- Arayüz ---------- */

	function baslat( kok ) {
		const bul = function ( secici ) {
			return kok.querySelector( secici );
		};
		const girdi = bul( '.kp-madde' );
		const ekle = bul( '.kp-form [type="submit"]' );
		const sayac = bul( '.kp-sayac' );
		const mumlar = bul( '.kp-mumlar' );
		const liste = bul( '.kp-liste' );
		const durum = bul( '.kp-durum' );
		const bitti = bul( '.kp-bitti' );
		const konfeti = bul( '.kp-konfeti' );
		const onizleme = bul( '.kp-onizleme' );
		const resim = bul( '.kp-onizleme img' );

		// Her modun kendi listesi var; mod değişince yazılanlar kaybolmaz.
		const listeler = { basardim: [], basaramadim: [] };
		let mod = bul( '.kp-modlar input:checked' ).value;
		let gorselAdresi = '';

		// Durum yazısını ve bitiş bölümünü günceller; bütün mumlar söndüyse true döner.
		function durumuYaz() {
			const maddeler = listeler[ mod ];
			const yanan = maddeler.filter( function ( madde ) {
				return madde.yaniyor;
			} ).length;
			const tamam = maddeler.length > 0 && yanan === 0;

			bitti.hidden = ! tamam;
			onizleme.hidden = true;
			konfeti.textContent = '';
			if ( ! maddeler.length ) {
				durum.textContent = 'Pastan mumlarını bekliyor.';
			} else if ( tamam ) {
				durum.textContent = KUTLAMA[ mod ];
			} else {
				durum.textContent = yanan + ' mum yanıyor. Söndürmek için dokun!';
			}
			return tamam;
		}

		function konfetiAt() {
			for ( let i = 0; i < 28; i++ ) {
				const parca = oge( 'i' );
				parca.style.left = Math.random() * 100 + '%';
				parca.style.background = RENKLER[ i % RENKLER.length ];
				parca.style.animationDelay = Math.random() * 0.7 + 's';
				konfeti.appendChild( parca );
			}
		}

		function mumOlustur( madde, i ) {
			const mum = oge( 'button', 'kp-mum' );
			mum.type = 'button';
			mum.style.setProperty( '--kp-mum', RENKLER[ i % RENKLER.length ] );
			mum.append( oge( 'span', 'kp-alev' ), oge( 'span', 'kp-cubuk', i + 1 ) );

			function guncelle() {
				mum.classList.toggle( 'sondu', ! madde.yaniyor );
				mum.setAttribute( 'aria-disabled', String( ! madde.yaniyor ) );
				mum.setAttribute(
					'aria-label',
					i + 1 + '. mum, ' + ( madde.yaniyor ? 'yanıyor, söndür: ' : 'söndü: ' ) + madde.metin
				);
			}

			mum.addEventListener( 'click', function () {
				if ( ! madde.yaniyor ) {
					return;
				}
				madde.yaniyor = false;
				guncelle();
				if ( durumuYaz() ) {
					konfetiAt();
				}
			} );
			guncelle();
			return mum;
		}

		function satirOlustur( madde, i ) {
			const satir = oge( 'li' );
			const sil = oge( 'button', 'kp-sil', 'Sil' );
			sil.type = 'button';
			sil.setAttribute( 'aria-label', 'Sil: ' + madde.metin );
			sil.addEventListener( 'click', function () {
				listeler[ mod ].splice( i, 1 );
				ciz();
				// Odak kaybolmasın: sıradaki "Sil" düğmesine, yoksa girdiye geç.
				const kalan = liste.querySelectorAll( '.kp-sil' );
				( kalan[ Math.min( i, kalan.length - 1 ) ] || girdi ).focus();
			} );
			satir.append( oge( 'span', '', i + 1 + '. ' + madde.metin ), sil );
			return satir;
		}

		function ciz() {
			const maddeler = listeler[ mod ];
			const dolu = maddeler.length >= EN_FAZLA;
			mumlar.replaceChildren( ...maddeler.map( mumOlustur ) );
			liste.replaceChildren( ...maddeler.map( satirOlustur ) );
			girdi.disabled = dolu;
			ekle.disabled = dolu;
			sayac.textContent = maddeler.length + ' / ' + EN_FAZLA + ' mum' + ( dolu ? ' (pasta doldu)' : '' );
			durumuYaz();
		}

		bul( '.kp-form' ).addEventListener( 'submit', function ( olay ) {
			olay.preventDefault();
			const metin = girdi.value.replace( /\s+/g, ' ' ).trim().slice( 0, EN_UZUN );
			if ( ! metin ) {
				durum.textContent = 'Önce bir madde yaz.';
				girdi.focus();
				return;
			}
			if ( listeler[ mod ].length >= EN_FAZLA ) {
				return;
			}
			listeler[ mod ].push( { metin: metin, yaniyor: true } );
			girdi.value = '';
			ciz();
			girdi.focus();
		} );

		bul( '.kp-modlar' ).addEventListener( 'change', function ( olay ) {
			mod = olay.target.value;
			ciz();
		} );

		bul( '.kp-yak' ).addEventListener( 'click', function () {
			listeler[ mod ].forEach( function ( madde ) {
				madde.yaniyor = true;
			} );
			ciz();
			mumlar.firstElementChild.focus();
		} );

		bul( '.kp-indir' ).addEventListener( 'click', function () {
			gorselCiz( mod, listeler[ mod ] ).toBlob( function ( blob ) {
				if ( ! blob ) {
					durum.textContent = 'Görsel oluşturulamadı, bir daha dener misin?';
					return;
				}
				if ( gorselAdresi ) {
					URL.revokeObjectURL( gorselAdresi );
				}
				gorselAdresi = URL.createObjectURL( blob );
				resim.src = gorselAdresi;
				onizleme.hidden = false;

				const baglanti = oge( 'a' );
				baglanti.href = gorselAdresi;
				baglanti.download = 'yil-sonu-pastam-2026.png';
				document.body.appendChild( baglanti );
				baglanti.click();
				baglanti.remove();
			}, 'image/png' );
		} );

		ciz();
	}

	document.querySelectorAll( '.kapsul-pasta' ).forEach( baslat );
}() );
