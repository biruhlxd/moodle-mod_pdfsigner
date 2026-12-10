pdf.js (Mozilla) - https://github.com/mozilla/pdf.js

Version: 3.11.174 (pdfjs-dist, legacy build)

Why the legacy 3.x build: it ships a UMD bundle that registers itself with RequireJS as
"pdfjs-dist/build/pdf", which Moodle's AMD loader can consume directly. pdf.js 4.x+ is ES-module only.
Security: CVE-2024-4367 is mitigated by always passing isEvalSupported: false (see amd/src/pdfjs.js).

To update:
  npm pack pdfjs-dist@<version>
  copy package/legacy/build/pdf.min.js and pdf.worker.min.js here
  update thirdpartylibs.xml
