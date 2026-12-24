/**
 * The page of a tag: the addresses only when they matter.
 */
document.querySelectorAll( '[data-openplug-pages]' ).forEach( ( choice ) => {
	const paths = choice.parentNode.querySelector( '[data-openplug-paths]' );
	const show = () => ( paths.hidden = choice.value === 'all' );
	choice.addEventListener( 'change', show );
	show();
} );
