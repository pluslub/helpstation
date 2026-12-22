export const formatDate = (date) => {
    const year = date.getFullYear();
    const month = date.getMonth() + 1;    //月は0～11で表されるので+1する
    const day = date.getDate();

    //'yyyy-MM-dd'の文字列を作成
    return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

//yyyy-MM-ddをM/dに変換
export const formatMonthDay = (date) => {
    const month = Number(date.slice(5, 7));
    const day = Number(date.slice(8, 10));

    //'M/d'の文字列を作成
    return `${month}/${day}`;
}
