# PDF form & signature (mod_pdfsigner)

Activity module: upload a PDF, place text, date, checkbox, name and signature fields on it, and let participants fill in and sign it in the browser (desktop or mobile). Each participant gets a flattened, signed PDF with a SHA-256 fingerprint; teachers can see who has signed and download the copies.

Supports activity completion ("must sign"), backup and restore, course reset and the Privacy API. Requires Moodle 4.4+.

Extensible through hooks (`classes/hook/`): add field types, post-process the PDF, add actions to the signed copies page. The optional **PDF signer Pro** add-on (`local_pdfsignerpro`) uses these to add initials and typed signatures, profile-prefilled fields, an audit certificate page, certificate-based digital signatures, email receipts and ZIP download.

Bundled third-party code: pdf.js 3.11.174 (Apache-2.0), see `thirdpartylibs.xml`.
