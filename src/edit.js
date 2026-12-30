import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
	PlainText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	Button,
} from '@wordpress/components';

import './editor.css';

export default function Edit( { attributes, setAttributes } ) {
	const {
		items,
		headingLevel,
		sectionTitle,
		firstOpen,
		singleOpen,
		emitSchema,
	} = attributes;

	function updateItem( index, field, value ) {
		const next = items.map( ( item, i ) =>
			i === index ? { ...item, [ field ]: value } : item
		);
		setAttributes( { items: next } );
	}

	function addItem() {
		const id = crypto.randomUUID
			? crypto.randomUUID()
			: Date.now() + '-' + Math.random();
		setAttributes( {
			items: [ ...items, { id, question: '', answer: '' } ],
		} );
	}

	function removeItem( index ) {
		setAttributes( { items: items.filter( ( _, i ) => i !== index ) } );
	}

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Display', 'pano-faqs-schema' ) }>
					<SelectControl
						label={ __(
							'Question heading level',
							'pano-faqs-schema'
						) }
						value={ String( headingLevel ) }
						options={ [
							{ label: 'H2', value: '2' },
							{ label: 'H3', value: '3' },
							{ label: 'H4', value: '4' },
						] }
						onChange={ ( val ) =>
							setAttributes( { headingLevel: Number( val ) } )
						}
					/>
					<TextControl
						label={ __( 'Section title', 'pano-faqs-schema' ) }
						help={ __(
							'Adds a visible heading above the list. Leave blank for no heading.',
							'pano-faqs-schema'
						) }
						value={ sectionTitle }
						onChange={ ( val ) =>
							setAttributes( { sectionTitle: val } )
						}
					/>
					<ToggleControl
						label={ __( 'Open first item', 'pano-faqs-schema' ) }
						checked={ firstOpen }
						onChange={ ( val ) =>
							setAttributes( { firstOpen: val } )
						}
					/>
					<ToggleControl
						label={ __(
							'Exclusive accordion',
							'pano-faqs-schema'
						) }
						help={ __(
							'Only one item can be open at a time.',
							'pano-faqs-schema'
						) }
						checked={ singleOpen }
						onChange={ ( val ) =>
							setAttributes( { singleOpen: val } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Schema', 'pano-faqs-schema' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __(
							'Emit FAQPage schema',
							'pano-faqs-schema'
						) }
						help={ __(
							'Disable if your SEO plugin already outputs FAQPage JSON-LD.',
							'pano-faqs-schema'
						) }
						checked={ emitSchema }
						onChange={ ( val ) =>
							setAttributes( { emitSchema: val } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				{ items.map( ( item, index ) => (
					<div
						key={ item.id || index }
						className="pano-faq-editor__item"
					>
						<PlainText
							aria-label={ __( 'Question', 'pano-faqs-schema' ) }
							placeholder={ __(
								'Question…',
								'pano-faqs-schema'
							) }
							value={ item.question }
							onChange={ ( val ) =>
								updateItem( index, 'question', val )
							}
							className="pano-faq-editor__question"
						/>
						<RichText
							tagName="div"
							aria-label={ __( 'Answer', 'pano-faqs-schema' ) }
							placeholder={ __( 'Answer…', 'pano-faqs-schema' ) }
							value={ item.answer }
							onChange={ ( val ) =>
								updateItem( index, 'answer', val )
							}
							className="pano-faq-editor__answer"
						/>
						<Button
							variant="link"
							isDestructive
							onClick={ () => removeItem( index ) }
						>
							{ __( 'Remove item', 'pano-faqs-schema' ) }
						</Button>
					</div>
				) ) }

				<Button variant="secondary" onClick={ addItem }>
					{ __( 'Add FAQ item', 'pano-faqs-schema' ) }
				</Button>
			</div>
		</>
	);
}
