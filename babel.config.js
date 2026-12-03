/**
 * WordPress 6.5 has no "react-jsx-runtime" script (added in 6.6), so JSX is compiled to
 * createElement() calls from @wordpress/element instead of the automatic runtime.
 * Every file with JSX imports createElement (and Fragment when needed).
 */
module.exports = {
	presets: [ '@wordpress/babel-preset-default' ],
	plugins: [
		[
			'@babel/plugin-transform-react-jsx',
			{
				runtime: 'classic',
				pragma: 'createElement',
				pragmaFrag: 'Fragment',
			},
		],
	],
};
