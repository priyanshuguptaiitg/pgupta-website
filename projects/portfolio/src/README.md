# Portfolio Optimization System — source

Everything from [github.com/priyanshuguptaiitg/portfolio](https://github.com/priyanshuguptaiitg/portfolio),
restructured into groups so each kind of artifact is easy to find. The
interactive explorer at `../` (`index.html`) and the report viewer at
`../report/` are built from these files.

## Layout

| Group | Contents |
| --- | --- |
| `code/portfolio.R` | The R software — Markowitz MVP + MVL over the stock data. Cleaned: portable data path, `riskmvl` bug fixed. `code/portfolio.R.orig` is the verbatim original script. |
| `data/stockdata.xlsx` | The thesis dataset: weekly returns for 87 stocks over 261 weeks. Columns are `V1`–`V87` — no tickers are recorded. |
| `report/` | The M.Sc. report's LaTeX sources (`report.tex`, `chapter1–3.tex`, `bib.bib`), the IITG logo, and `figures/` (all referenced by the sources). The compiled report lives at `../../report/report.pdf` — one copy, served by the site's report viewer. |
| `output/` | The original R console transcript. |

## Run the R software

```r
install.packages(c("readxl", "matlib"))
setwd("src/code")
source("portfolio.R")
```

Expected output (weekly basis): MVP return `0.0009568303`,
MVP variance `8.921528e-05`.

## Regenerating `data.js`

The explorer consumes the mean vector and covariance matrix precomputed
from the data:

```bash
python3 - <<'PY'
import pandas as pd, numpy as np, json
A = pd.read_excel("data/stockdata.xlsx").values.astype(float)
mu = [round(float(x), 12) for x in A.mean(axis=0)]
C = np.cov(A, rowvar=False, ddof=1)
js = ("window.FRONTIER_DATA = " +
      json.dumps({"n": len(mu), "weeks": len(A), "mu": mu,
                  "cov": [[round(float(v), 12) for v in row] for row in C]},
                 separators=(",", ":")) + ";")
open("../data.js", "w").write(js)
PY
```
