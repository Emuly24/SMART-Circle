# Sourced by suites whose checks only make sense in term time. Needs $MYSQL.
# term_on: if today is a school holiday, the term that just ended is stretched to today. term_off puts it back.
TERM_PIN=""
term_on() {
    TERM_PIN=$($MYSQL -N -e "SELECT CONCAT(id, ' ', closes_on) FROM terms WHERE opens_on <= CURDATE() ORDER BY opens_on DESC LIMIT 1")
    [[ -z "$TERM_PIN" ]] || $MYSQL -e "UPDATE terms SET closes_on = GREATEST(closes_on, CURDATE()) WHERE id = ${TERM_PIN%% *}"
}
term_off() {
    [[ -z "$TERM_PIN" ]] || $MYSQL -e "UPDATE terms SET closes_on = '${TERM_PIN##* }' WHERE id = ${TERM_PIN%% *}"
    TERM_PIN=""
}
