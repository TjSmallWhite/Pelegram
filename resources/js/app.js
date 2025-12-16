import './bootstrap';
import nacl from 'tweetnacl';
import util from 'tweetnacl-util';
import bcrypt from 'bcryptjs';
import './crypto';

window.nacl = nacl;
window.util = util;
window.dcodeIO = { bcrypt: bcrypt };

console.log('Gelegram Crypto Core Loaded.');
