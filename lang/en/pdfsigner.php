<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for mod_pdfsigner.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addfield'] = 'Add a field';
$string['addfieldhelp'] = 'Choose a field type, then click on the document where it should go. Drag to move, use the corner to resize.';
$string['adoptsign'] = 'Adopt and sign';
$string['allowresubmit'] = 'Allow signing again';
$string['allowresubmit_help'] = 'If enabled, people can replace their signed copy with a new one. The previous copy is discarded.';
$string['alreadysubmitted'] = 'You have already signed this document.';
$string['answers'] = 'answers';
$string['backtoactivity'] = 'Back to the activity';
$string['cannotreadtemplate'] = 'The PDF template could not be read.';
$string['cannotrender'] = 'The document could not be displayed.';
$string['clear'] = 'Clear';
$string['clicktosign'] = 'Click to sign';
$string['completiondetail:submit'] = 'Sign the document';
$string['completionsubmit'] = 'Student must sign the document';
$string['confirmdeletesubmission'] = 'Delete the signed copy of {$a}? They will be able to sign again.';
$string['confirmrequestnew'] = 'Ask everyone to sign this document again? Use this after the document has changed. Every signed copy is kept, but counts as outdated: activity completion is reset and each person sees the form again. When they sign the new version, their earlier copy stays available on this page.';
$string['confirmsign'] = 'By clicking "Sign document" you agree that your electronic signature and the details you entered are legally equivalent to signing this document by hand.';
$string['confirmsigntitle'] = 'Sign document';
$string['currentversion'] = 'Current version of the document: {$a}.';
$string['deleteallsubmissions'] = 'Delete all signed copies';
$string['deletefield'] = 'Delete field';
$string['downloadanswers'] = 'Download all answers';
$string['downloadsigned'] = 'Download signed PDF';
$string['drawsignature'] = 'Draw your signature below using your mouse, finger or stylus.';
$string['editfields'] = 'Place fields';
$string['editorkeys'] = 'Tip: select a field and use the arrow keys to nudge it (Shift for bigger steps), Delete to remove it.';
$string['eventsignaturesrequested'] = 'New signatures requested';
$string['eventsubmissioncreated'] = 'Document signed';
$string['fieldcolumn'] = '{$a->label} (p.{$a->page})';
$string['fieldlabel'] = 'Label';
$string['fieldrequired'] = 'Please complete the field "{$a}".';
$string['fieldssaved'] = 'Fields saved.';
$string['fieldswithsubmissions'] = '{$a} people have already signed. Changing fields does not alter their existing signed copies.';
$string['fieldtype_checkbox'] = 'Checkbox';
$string['fieldtype_date'] = 'Date';
$string['fieldtype_fullname'] = 'Full name';
$string['fieldtype_longtext'] = 'Long text';
$string['fieldtype_signature'] = 'Signature';
$string['fieldtype_text'] = 'Text';
$string['filehash'] = 'Document fingerprint (SHA-256)';
$string['inthepdf'] = 'In the signed PDF';
$string['invaliddate'] = 'The date in "{$a}" is not valid.';
$string['invalidsignature'] = 'The signature image is not valid.';
$string['ipaddress'] = 'IP address';
$string['modulename'] = 'PDF form & signature';
$string['modulename_help'] = 'Upload a PDF, place fields such as text, dates, check boxes and signatures on it, and let participants fill it in and sign it in the browser. Each participant gets their own signed PDF, which teachers can download.';
$string['modulenameplural'] = 'PDF forms & signatures';
$string['newsignaturesrequested'] = 'Everyone has been asked to sign the document again.';
$string['nofields'] = 'No fields have been placed on this document yet.';
$string['nofieldsteacher'] = 'No fields have been placed yet, so nobody can sign. <a href="{$a}">Place fields</a>.';
$string['nosubmissions'] = 'Nobody has signed yet.';
$string['notemplate'] = 'No PDF template has been uploaded. Edit the activity settings to upload one.';
$string['notready'] = 'This document is not ready to be signed yet.';
$string['pdfsigner:addinstance'] = 'Add a new PDF form & signature activity';
$string['pdfsigner:deletesubmissions'] = 'Delete signed copies';
$string['pdfsigner:managefields'] = 'Place fields on the PDF';
$string['pdfsigner:submit'] = 'Fill in and sign the PDF';
$string['pdfsigner:view'] = 'View PDF form & signature activity';
$string['pdfsigner:viewsubmissions'] = 'View and download signed copies';
$string['pluginadministration'] = 'PDF form & signature administration';
$string['pluginname'] = 'PDF form & signature';
$string['privacy:metadata:core_files'] = 'The signed PDF of each participant is stored in the file system.';
$string['privacy:metadata:submission'] = 'A participant\'s signed copy of the document.';
$string['privacy:metadata:submission:data'] = 'The values the participant entered (signature images are only kept inside the signed PDF).';
$string['privacy:metadata:submission:filehash'] = 'SHA-256 fingerprint of the signed PDF.';
$string['privacy:metadata:submission:ipaddress'] = 'The IP address the document was signed from.';
$string['privacy:metadata:submission:timecreated'] = 'When the document was first signed.';
$string['privacy:metadata:submission:timemodified'] = 'When the document was last signed.';
$string['privacy:metadata:submission:userid'] = 'The participant who signed.';
$string['privacy:metadata:submission:version'] = 'The version of the document that was signed.';
$string['privacy:submissionpath'] = 'Signed document';
$string['pro_heading'] = 'PDF form & signature Pro';
$string['pro_info'] = 'You are using the free edition. The Pro add-on (local_pdfsignerpro) adds initials and typed signatures, profile-prefilled fields, an audit certificate page, certificate-based digital signatures (PAdES-style, verifiable in Adobe Reader), email receipts and bulk ZIP download.';
$string['pro_installed'] = 'The Pro add-on is installed. Manage it in <a href="{$a}">its settings</a>.';
$string['progress'] = '{$a->done} of {$a->total} required fields completed';
$string['requestnew'] = 'Ask everyone to sign again';
$string['required'] = 'required';
$string['signagain'] = 'Sign again';
$string['signature'] = 'Signature';
$string['signdocument'] = 'Sign document';
$string['signed'] = 'Signed';
$string['signedsuccess'] = 'Thank you, the document has been signed.';
$string['signnewversion'] = 'This document has changed since you signed it on {$a->date}. Please read it and sign the new version. Your earlier <a href="{$a->url}">signed copy</a> is kept.';
$string['statuscurrent'] = 'Signed (version {$a})';
$string['statusoutdated'] = 'Outdated (version {$a})';
$string['submissiondeleted'] = 'Signed copy deleted.';
$string['submissions'] = 'Signed copies';
$string['submissionsummary'] = '{$a->signed} signed, {$a->pending} still to sign.';
$string['template'] = 'PDF document';
$string['template_help'] = 'The PDF that participants will fill in and sign. After saving, use "Place fields" to put text boxes, dates, check boxes and signature boxes on it.';
$string['templateincompatible'] = 'This PDF cannot be processed: {$a}. Ask your administrator to set the Ghostscript path (Site administration > Server > System paths), which lets newer PDFs be converted automatically, or save the PDF as PDF 1.4.';
$string['timesigned'] = 'Signed on';
$string['unknownfieldtype'] = 'Unknown field type "{$a}".';
$string['versionprefix'] = 'Version {$a}';
$string['viewsubmissions'] = 'View signed copies ({$a})';
$string['youhavesigned'] = 'You signed this document on {$a}.';
