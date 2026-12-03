/**
 * Extension points used by the Pro script (build/pro__premium_only.js) and the upgrade links
 * shown in the free version. The free script contains no Pro features, only these hooks.
 */
import { applyFilters } from '@wordpress/hooks';

const config =
	( window.quilioProductOptions && window.quilioProductOptions.pro ) || {};

export const PRO = {
	active: !! config.active,
	installed: !! config.installed,
	upgradeUrl: config.upgradeUrl || '',
	accountUrl: config.accountUrl || '',
	activate: config.activate || '',
};

/**
 * Elements added by Pro to an area of the screen.
 *
 * @param {string} area    Area: "suggestions", "pageActions" or "pagesToolbar".
 * @param {Object} context Data for the extensions.
 * @return {Array} Elements.
 */
export function proSlot( area, context ) {
	return PRO.active
		? applyFilters( `quilioProductOptions.${ area }`, [], context ) || []
		: [];
}

/**
 * Extra tabs of the plugin screen, added by Pro: { name, label, render( { notify } ) }.
 *
 * Read when rendering: the Pro script registers its views after this file is loaded.
 *
 * @return {Array} Views.
 */
export function proViews() {
	return PRO.active
		? applyFilters( 'quilioProductOptions.views', [] ) || []
		: [];
}

/**
 * Ready-made groups added by Pro (they need Pro field types).
 *
 * @return {Array} Templates.
 */
export function proTemplates() {
	return PRO.active
		? applyFilters( 'quilioProductOptions.templates', [] ) || []
		: [];
}
