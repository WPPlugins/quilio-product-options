import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import { __ } from '@wordpress/i18n';

const BASE = '/quilio-po/v1';

export const getGroups = () => apiFetch( { path: `${ BASE }/groups` } );

export const getGroup = ( id ) =>
	apiFetch( { path: `${ BASE }/groups/${ id }` } );

export const saveGroup = ( data ) =>
	apiFetch( { path: `${ BASE }/groups`, method: 'POST', data } );

export const deleteGroup = ( id ) =>
	apiFetch( { path: `${ BASE }/groups/${ id }`, method: 'DELETE' } );

export const duplicateGroup = ( id ) =>
	apiFetch( { path: `${ BASE }/groups/${ id }/duplicate`, method: 'POST' } );

export const orderGroups = ( ids ) =>
	apiFetch( {
		path: `${ BASE }/groups/order`,
		method: 'POST',
		data: { ids },
	} );

export const lookup = ( kind, query ) =>
	apiFetch( {
		path: addQueryArgs( `${ BASE }/lookup`, { kind, ...query } ),
	} );

export const getSettings = () => apiFetch( { path: `${ BASE }/settings` } );

export const saveSettings = ( data ) =>
	apiFetch( { path: `${ BASE }/settings`, method: 'POST', data } );

export const dismissReview = () =>
	apiFetch( { path: `${ BASE }/review/dismiss`, method: 'POST' } );

/**
 * Readable message from an apiFetch error.
 *
 * @param {Object} error Error thrown by apiFetch.
 * @return {string} Message.
 */
export const errorMessage = ( error ) =>
	( error && error.message ) ||
	__( 'Unexpected error.', 'quilio-product-options' );

export const getImports = () => apiFetch( { path: `${ BASE }/import` } );

export const runImport = ( source ) =>
	apiFetch( { path: `${ BASE }/import/${ source }`, method: 'POST' } );
