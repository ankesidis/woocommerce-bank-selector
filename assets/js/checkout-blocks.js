( function () {
	'use strict';

	var registry = window.wc && window.wc.wcBlocksRegistry;
	var settingsApi = window.wc && window.wc.wcSettings;
	var element = window.wp && window.wp.element;
	var i18n = window.wp && window.wp.i18n;
	var sanitize = window.wc && window.wc.sanitize;
	var htmlEntities = window.wp && window.wp.htmlEntities;

	if ( ! registry || ! settingsApi || ! element || ! registry.registerPaymentMethod ) {
		return;
	}

	var getPaymentMethodData = settingsApi.getPaymentMethodData;
	var getSetting = settingsApi.getSetting;
	var createElement = element.createElement;
	var useEffect = element.useEffect;
	var useState = element.useState;
	var Fragment = element.Fragment;
	var RawHTML = element.RawHTML;

	var bacsSettings = getPaymentMethodData( 'bacs', {} );
	var bankSelector = getSetting( 'woocommerceBankSelectorData', {} );
	var i18nStrings = bankSelector.i18n || {};
	var fieldKey = bankSelector.fieldKey || 'wc_bank_selector_account';
	var selectorLabel = bankSelector.label || i18nStrings.fieldLabel || 'Select bank account for deposit';
	var placeholder = bankSelector.placeholder || i18nStrings.placeholder || 'Select a bank account…';
	var accounts = bankSelector.accounts || [];
	var requiresSelection = !! bankSelector.requiresSelection;
	var defaultTitle = i18n.__( 'Direct bank transfer', 'woocommerce' );
	var title = htmlEntities.decodeEntities( bacsSettings.title || '' ) || defaultTitle;
	var description = bacsSettings.description || '';

	function PaymentLabel( props ) {
		var PaymentMethodLabel = props.components.PaymentMethodLabel;
		return createElement( PaymentMethodLabel, { text: title } );
	}

	function BacsContent( props ) {
		var selectedState = useState( '' );
		var selected = selectedState[ 0 ];
		var setSelected = selectedState[ 1 ];
		var eventRegistration = props.eventRegistration || {};
		var emitResponse = props.emitResponse || {};
		var onPaymentSetup =
			eventRegistration.onPaymentSetup || eventRegistration.onPaymentProcessing;

		useEffect(
			function () {
				if ( ! requiresSelection && accounts.length === 1 ) {
					setSelected( accounts[ 0 ].value );
				}
			},
			[]
		);

		useEffect(
			function () {
				if ( ! onPaymentSetup || ! emitResponse.responseTypes ) {
					return undefined;
				}

		var unsubscribe = onPaymentSetup( function () {
					if ( accounts.length > 1 && ! selected ) {
						return {
							type: emitResponse.responseTypes.ERROR,
							message:
								i18nStrings.validationError ||
								i18n.__(
									'Please select a bank account for your deposit.',
									'woocommerce-bank-selector'
								),
						};
					}

					var value = selected;

					if ( ! value && accounts.length === 1 ) {
						value = accounts[ 0 ].value;
					}

					if ( ! value ) {
						return { type: emitResponse.responseTypes.SUCCESS };
					}

					var paymentMethodData = {};
					paymentMethodData[ fieldKey ] = value;

					return {
						type: emitResponse.responseTypes.SUCCESS,
						meta: {
							paymentMethodData: paymentMethodData,
						},
					};
				} );

				return unsubscribe;
			},
			[
				selected,
				onPaymentSetup,
				emitResponse.responseTypes,
			]
		);

		return createElement(
			Fragment,
			null,
			description
				? createElement( RawHTML, {
					children: sanitize.sanitizeHTML( description ),
				} )
				: null,
			accounts.length > 1
				? createElement(
					'div',
					{ className: 'wc-bank-selector-field wc-block-components-form' },
					createElement(
						'div',
						{
							className:
								'wc-block-components-text-input wc-bank-selector-select-wrap',
						},
						createElement(
							'label',
							{ htmlFor: 'wc-bank-selector-blocks-select' },
							selectorLabel,
							requiresSelection
								? createElement(
									'abbr',
									{
										className: 'required',
										title:
											i18nStrings.required ||
											i18n.__(
												'required',
												'woocommerce-bank-selector'
											),
									},
									'*'
								)
								: null
						),
						createElement(
							'select',
							{
								id: 'wc-bank-selector-blocks-select',
								className: 'wc-bank-selector-select',
								value: selected,
								required: accounts.length > 1,
								onChange: function ( event ) {
									setSelected( event.target.value );
								},
							},
							createElement( 'option', { value: '' }, placeholder ),
							accounts.map( function ( account ) {
								return createElement(
									'option',
									{
										key: account.value,
										value: account.value,
									},
									account.label
								);
							} )
						)
					)
				)
				: null
		);
	}

	registry.registerPaymentMethod( {
		name: 'bacs',
		label: createElement( PaymentLabel ),
		content: createElement( BacsContent ),
		edit: createElement( BacsContent ),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: title,
		supports: {
			features: bacsSettings.supports || [],
		},
	} );
}() );
