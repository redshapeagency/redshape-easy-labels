/**
 * Bulk label selector UI — edit.php list tables.
 *
 * Strings are passed from PHP via wp_localize_script() as
 * redshapeEasylabelsBulk.i18n.selectLabel / selectPosts.
 */
jQuery( document ).ready( function ( $ ) {
    var bulk = typeof redshapeEasylabelsBulk !== 'undefined'
        ? redshapeEasylabelsBulk
        : { i18n: {} };
    var i18n = bulk.i18n || {};

    function getForm() {
        return $( '#posts-filter' );
    }

    function getActions() {
        return getForm().find( 'select[name=action], select[name=action2]' );
    }

    function getSelector() {
        return $( '#bulk-label-selector' ).first();
    }

    function getLabelSelect() {
        return $( '#bulk_content_label' ).first();
    }

    function getConfirmButton() {
        return $( '#bulk-label-confirm' ).first();
    }

    function mountBulkLabelSelector() {
        var selector = getSelector();
        var actions  = getActions();
        if ( ! selector.length || ! actions.length ) {
            return;
        }

        var topAction = getForm().find( '.tablenav.top select[name=action]' ).first();
        ( topAction.length ? topAction : actions.first() ).parent().append( selector );
    }

    $( document )
        .off( 'change.redshapeEasylabelsBulkAction', '#posts-filter select[name=action], #posts-filter select[name=action2]' )
        .on( 'change.redshapeEasylabelsBulkAction', '#posts-filter select[name=action], #posts-filter select[name=action2]', function () {
            var selector = getSelector();
            var select   = getLabelSelect();
            var confirm  = getConfirmButton();

            if ( ! selector.length ) {
                return;
            }

            if ( $( this ).val() === 'apply_content_label' ) {
                selector.show();
            } else {
                selector.hide();
                select.val( '' );
                confirm.prop( 'disabled', true );
            }
        } )
        .off( 'change.redshapeEasylabelsBulkLabel', '#bulk_content_label' )
        .on( 'change.redshapeEasylabelsBulkLabel', '#bulk_content_label', function () {
            getConfirmButton().prop( 'disabled', $( this ).val() === '' );
        } )
        .off( 'click.redshapeEasylabelsBulkConfirm', '#bulk-label-confirm' )
        .on( 'click.redshapeEasylabelsBulkConfirm', '#bulk-label-confirm', function ( e ) {
            e.preventDefault();

            var select = getLabelSelect();
            var form   = getForm();
            if ( select.val() === '' ) {
                alert( i18n.selectLabel || '' );
                return;
            }

            var selectedPosts = form.find( 'input[name="post[]"]:checked' );
            if ( selectedPosts.length === 0 ) {
                alert( i18n.selectPosts || '' );
                return;
            }

            getActions().val( 'apply_content_label' );
            form.find( 'input[name="bulk_content_label"]' ).remove();
            form.append( $( '<input>', {
                type: 'hidden',
                name: 'bulk_content_label',
                value: String( select.val() || '' )
            } ) );
            form.submit();
        } )
        .off( 'click.redshapeEasylabelsBulkCancel', '#bulk-label-cancel' )
        .on( 'click.redshapeEasylabelsBulkCancel', '#bulk-label-cancel', function () {
            getSelector().hide();
            getActions().val( '-1' );
            getLabelSelect().val( '' );
            getConfirmButton().prop( 'disabled', true );
        } )
        .off( 'submit.redshapeEasylabelsBulk', '#posts-filter' )
        .on( 'submit.redshapeEasylabelsBulk', '#posts-filter', function ( e ) {
            var form    = $( this );
            var actions = form.find( 'select[name=action], select[name=action2]' );
            var active  = actions.filter( function () {
                return $( this ).val() !== '-1';
            } ).val();

            if ( active === 'apply_content_label' && ! form.find( 'input[name="bulk_content_label"]' ).length ) {
                e.preventDefault();
                getSelector().show();
                return false;
            }
        } );

    $( document )
        .off( 'redshapeEasylabels:tableUpdated.redshapeEasylabelsBulk' )
        .on( 'redshapeEasylabels:tableUpdated.redshapeEasylabelsBulk', mountBulkLabelSelector );

    mountBulkLabelSelector();
} );
