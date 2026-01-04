<?php
/**
 * A MediaWiki extension that adds the following tags:
 * <chem>: for the formatting of chemical formulae.
 *
 * The i18n file is required for operation!
 * Installation: copy this file and ChemFunctions.i18n.php into the extensions directory
 *   and add "require_once( "$IP/extensions/ChemFunctions.php" );" to localsettings.php (using the correct path)
 *
 * @file
 * @ingroup Extensions
 *
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License 2.0 or later
 */

if ( !defined( 'MEDIAWIKI' ) ) die();

$wgExtensionCredits['parserhook'][] = array(
        'author' => 'Ikuo Obataya',
        'email'  => 'I.Obataya@gmail.com',
        'date'   => '2009-09-13',
        'name'   => 'Chemical Formula Plugin',
        'descriptionmsg'   => 'Format chemical formula',
	'descriptionmsg' => 'chemicalsource-desc',
	'url'            => 'https://www.mediawiki.org/wiki/Extension:Chemistry'
);

/** Chemform wikipedia extension.
 *
 *   Formats the text between the tags as a chemical formula,
 *    First: all numericals are put in subscript.
 *    Second:  and - are put in superscript
 *    Third: all numericals preceding a + or a - are converted from subscript to superscript.
 *
 * usage: <chem query="formula to be searched for" link wikilink>formula</chem>
 *  (all parameters are optional).
 * Parameters:
 *   query: alternate (e.g. CAS-sorted) formula to search for (plain formula, e.g. "C12H22O11")
 *   link: results in the text between the tags to be a link to special:chemicalsources.
 *     N.B.  : use noprocess with the searchfor parameter, otherwise search results may (!) be garbage/broken links.
 *     N.B.2 : the text between the tags is interpreted as HTML, not as wikitext!
 *   wikilink: makes the text between the tags a wikilink.
 *
 * Written by Dirk Beetstra, Oct. 2, 2006.
 */

$wgExtensionMessagesFiles['ChemFunctions'] = dirname( __FILE__ ) . '/ChemFunctions.i18n.php';

$wgHooks['ParserFirstCallInit'][] = 'wfChemFormExtension';

function wfChemFormExtension( $parser ) {
	$parser->setHook( "chem", "RenderChemForm" );
	return true;
}

function RenderChemForm( $input, $argv ) {
	# add messages
	

	$link = false;
	$wikilink = false;
	$showthis = $input;
	$searchfor = $input;

	if ( isset( $argv["link"] ) )
		$link =  $argv["link"];

	if ( isset( $argv["wikilink"] ) )
		$wikilink = $argv["wikilink"];

	if ( isset( $argv["query"] ) )
		$searchfor = $argv["query"];

	if ( !$showthis )
		$showthis = $searchfor;

	$showthis = htmlentities( Sanitizer::StripAllTags ( $showthis ) );                   # tagstripping

	$pattern = array("/([A-Za-z\]\)]+)(0)/", "/[\|]?([0-9]*)[\^]/", "/([^ ][\]\)]?)[\|]?(([\-\+][0-9]*)|([0-9]*[\-\+]))/", "/([A-Z]|[a-z]|\)|\])([1-9][0-9]*)/");
	$replace = array("\${1}<sup>\${2}</sup>", "<sup>\${1}</sup>", "\${1}<sup>\${2}</sup>","\${1}<sub>\${2}</sub>");
	return preg_replace($pattern,$replace,$showthis);

	$pattern = array("/<sup>([^<]+)<\/sup>/","/<sub>([^<]+)<\/sub>/");
	$replace = array("<text:span text:style-name=\"sup\">\${1}</text:span>",
                       "<text:span text:style-name=\"sub\">\${1}</text:span>"); 
	return preg_replace($pattern,$replace,$showthis);

	#$showthis = preg_replace( "/[0-9]+/", "<sub>$0</sub>", $showthis );                    # All numbers down
	#$showthis = preg_replace( "/[\+\-]/", "<sup>$0</sup>", $showthis );                    # + and - up
	#$showthis = preg_replace( "/<\/sub><sup>/", "", $showthis );                           # </sub><sup> should not occur
	#$showthis = preg_replace( "/<sub>([0-9\+\-]+)<\/sup>/", "<sup>$1</sup>", $showthis );  # and <sub>whatever</sup> to <sup>..</sup>

	$searchfor = htmlentities( Sanitizer::StripAllTags ( $searchfor ) );

	if ( ! ( $showthis . $searchfor ) ) {
		return wfMsg( 'chemFunctions_ChemFormInputError' );
	}

	if ( $link ) {
		$title = SpecialPage::getTitleFor( 'Chemicalsources' );
		$output = "<a href=\"" . $title->getFullUrl() . "?Formula=" . $searchfor .  "\">" . $showthis . "</a>";
	} elseif ( $wikilink ) {
		$title = Title::makeTitleSafe( NS_MAIN, $searchfor );

		if ( $title ) {
			$revision = Revision::newFromTitle( $title );

			if ( $revision ) {
				$output = "<a href=\"" . $title->getFullUrl() . "\">" . $showthis . "</a>";
			} else {
				$output = "<a href=\"" . $title->getFullUrl() . "?action=edit\" class=\"new\">" . $showthis . "</a>";
			}
		} else {
			$output = wfMsg( 'chemFunctions_ChemFormInputError' );
		}
	} else {
		$output = $showthis;
	}

	return $output;
}
