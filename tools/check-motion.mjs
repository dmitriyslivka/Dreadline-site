// Legacy reference; not a supported remaster command. See tools/LEGACY-QA.md.
import { animate } from 'motion';

if (typeof animate !== 'function') {
    throw new Error('Motion import is not available.');
}

console.log('Motion import OK');
