# Hill Cipher (2x2, letters-only) - Code Purpose Review

## High-level purpose
This page implements the **Hill cipher** for a **2x2 key matrix** using the alphabet `A..Z` mapped to `0..25` (mod 26).

It provides a simple UI where the user can choose **Encrypt** or **Decrypt**, enter:
- `Text`: plaintext or ciphertext
- `Key`: exactly **4 letters** (e.g., `HILL`)

It then:
1. Cleans input to A-Z only (removes non-letters)
2. Pads with `X` if needed to make the length even
3. Encrypts using `K * block (mod 26)`
4. Decrypts using the modular inverse matrix `K^-1` (only if invertible mod 26)

## Important functions (what each one is for)

### `cleanAZ($s)`
- Purpose: convert any input (text or key) to **uppercase letters only** (`A..Z`).
- Why it matters: Hill cipher works on the 26-letter alphabet; everything else must be removed/ignored.

### `mod26($x)`
- Purpose: compute a value modulo 26 and ensure it is in the range `0..25`.
- Why it matters: intermediate math (especially inverse-related calculations) can become negative; decryption/encryption must stay consistent under mod 26.

### `invMod26($a)`
- Purpose: compute the modular inverse of `a` modulo 26.
- How: uses the **Extended Euclidean Algorithm** to find `x` such that:
  - `a * x ≡ 1 (mod 26)`
- Why it matters: for decryption, we need `det(K)^-1 mod 26`. If no inverse exists, decryption cannot be performed.

### `keyToMatrix2($key)`
- Purpose: convert a **4-letter key** into a **2x2 matrix** `K`.
- Validation:
  - Key must be exactly 4 letters after cleaning.
- Mapping:
  - `A -> 0`, `B -> 1`, ..., `Z -> 25`
  - Matrix layout:
    - `[k0 k1; k2 k3]`
- Why it matters: the cipher transformation is entirely determined by this 2x2 matrix.

### `invMatrix2Mod26($K)`
- Purpose: compute the inverse matrix `K^-1` modulo 26.
- Steps:
  1. Compute determinant: `det = ad - bc`
  2. Compute `detInv = det^-1 mod 26`
  3. Apply the 2x2 inverse formula under mod 26:
     - `K^-1 = detInv * [ d  -b; -c  a ] (mod 26)`
- Validation:
  - If `det` has no inverse mod 26, it throws an error (decryption impossible).

### `hill2($text, $K)`
- Purpose: the core encrypt/decrypt routine.
- Input handling:
  - Clean `text` to A-Z only.
  - Require at least 1 letter after cleaning.
  - If the length is odd, pad with `X` to make it even.
- Processing:
  - Break the cleaned text into pairs: `(x0, x1)`
  - For each pair, compute:
    - `y = K * x (mod 26)`
  - Convert numeric results back to letters.
- Returns:
  - `clean`: cleaned input text
  - `pad`: number of padding `X` added (0 or 1)
  - `result`: final output text

## Request flow (how encryption/decryption happens)
1. Read POST fields:
   - `mode`: `encrypt` or `decrypt`
   - `text`: user text
   - `key`: 4-letter key
2. Convert the key into matrix `K` using `keyToMatrix2`.
3. If `mode` is `decrypt`:
   - Replace `K` with `K^-1` computed by `invMatrix2Mod26`.
4. Call `hill2($text, $K)` to produce output.
5. Catch errors and show them in the UI.

## UI purpose (why it looks like this)
The HTML section renders:
- A form with:
  - Encrypt/Decrypt selector
  - Text input area
  - Key input (4 letters)
- An output card that displays:
  - Cleaned input and result
  - Padding info
  - Clear error messages if:
    - key length is invalid
    - key is not invertible modulo 26
    - text has no valid letters after cleaning

## Math takeaway (1 sentence)
Encryption uses `K * block mod 26`, and decryption uses the inverse matrix `K^-1 * block mod 26` which exists only when `det(K)` is invertible modulo 26.

