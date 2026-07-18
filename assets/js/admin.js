( function( $ ) {
	'use strict';

	$( function() {
		var frame;

		function getCustomLogoUrl() {
			return $.trim( $( '.msbdmm-custom-logo-url' ).val() || '' );
		}

		function getMediaLogoUrl() {
			return $.trim( $( '.msbdmm-logo-url' ).val() || '' );
		}

		function updateLogoPreview( url ) {
			var $preview = $( '.msbdmm-logo-preview' ).empty();

			if ( url ) {
				$( '<img />', {
					src: url,
					alt: '',
					class: 'msbdmm-logo-preview-image'
				} ).appendTo( $preview );
				return;
			}

			$( '<p />', {
				class: 'description',
				text: msbdmmAdmin.noLogoText
			} ).appendTo( $preview );
		}

		function refreshLogoPreview() {
			updateLogoPreview( getCustomLogoUrl() || getMediaLogoUrl() );
		}

		$( document ).on( 'click', '.msbdmm-select-logo', function( event ) {
			event.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: msbdmmAdmin.selectLogoTitle,
				button: {
					text: msbdmmAdmin.useLogoText
				},
				multiple: false
			} );

			frame.on( 'select', function() {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				var imageUrl = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

				$( '.msbdmm-logo-id' ).val( attachment.id );
				$( '.msbdmm-logo-url' ).val( attachment.url );

				if ( ! getCustomLogoUrl() ) {
					updateLogoPreview( imageUrl );
				}

				$( '.msbdmm-remove-logo' ).prop( 'hidden', false );
			} );

			frame.open();
		} );

		$( document ).on( 'click', '.msbdmm-remove-logo', function( event ) {
			event.preventDefault();
			$( '.msbdmm-logo-id' ).val( '0' );
			$( '.msbdmm-logo-url' ).val( '' );
			refreshLogoPreview();
			$( this ).prop( 'hidden', true );
		} );

		$( document ).on( 'input change', '.msbdmm-custom-logo-url', refreshLogoPreview );
	} );
}( jQuery ) );
