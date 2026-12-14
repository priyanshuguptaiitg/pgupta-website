# Markowitz Model: Minimum Variance Portfolio (MVP) and Minimum Variance Line (MVL)
#
# The R software behind the Portfolio Optimization System (M.Sc. project,
# IIT Guwahati, April 2022). Cleaned from code_r.R in
# github.com/priyanshuguptaiitg/portfolio — same math, two fixes:
#   1. The data path is relative to this file (../data/stockdata.xlsx)
#      instead of a hard-coded desktop path.
#   2. BUG FIX: the MVL risk used the MVP weight vector (t(w)) instead of
#      the MVL weight vector (t(wmvl)).
# Validated against the thesis: MVP return = 0.0009568303,
# MVP variance = 8.921528e-05 (87 stocks, 261 weekly returns).
#
# Libraries: readxl, matlib — install.packages(c("readxl", "matlib"))

library(readxl)
library(matlib)

# Reading Excel file and converting into matrix
A <- as.matrix(read_excel("../data/stockdata.xlsx"))

T <- nrow(A) # Number of weeks (261)
N <- ncol(A) # Number of assets (87)

# Creating Unit Vector u
u <- matrix(1, 1, N)

# Creating Expectation Vector m (sample mean of weekly returns per stock)
m <- matrix(0, 1, N)
for (j in 1:N) {
  sum <- 0
  for (i in 1:T) {
    sum <- sum + A[i, j]
  }
  m[1, j] <- sum / T
}

# Creating Covariance Matrix c (sample covariance, ddof = 1)
c <- matrix(0, N, N)
for (i in 1:N) {
  for (j in 1:N) {
    c[i, j] <- cov(A[, i], A[, j])
  }
}

# Precalculating for faster runtime
ic <- inv(c)
p <- m %*% ic %*% t(m)
q <- u %*% ic %*% t(m)
r <- m %*% ic %*% t(u)
s <- u %*% ic %*% t(u)
M <- matrix(c(p, q, r, s), 2, 2)
d <- det(M)
iM <- inv(M)

# Minimum Variance Portfolio (MVP) weight vector
w <- u %*% ic / s[1, 1]
t(w)          # Weight vector in column form
rowSums(w)    # Sanity check: weights sum to 1

# Associated risk and returns
returns <- w %*% t(m)
risk <- w %*% c %*% t(w)
returns         # 0.0009568303 (weekly)
risk            # 8.921528e-05 (variance, weekly)

# For a given level of return mu, weights on the Minimum Variance Line (MVL)
mu <- 0.50
wmvl <- mu * ((s[1, 1] * m %*% ic - r[1, 1] * u %*% ic) / d) +
  (p[1, 1] * u %*% ic - q[1, 1] * m %*% ic) / d
t(wmvl)        # Weight vector in column form
rowSums(wmvl)   # Sanity check: weights sum to 1

# Associated risk and returns
returnsmvl <- wmvl %*% t(m)
riskmvl <- wmvl %*% c %*% t(wmvl) # FIXED: was t(w)
returnsmvl
riskmvl
