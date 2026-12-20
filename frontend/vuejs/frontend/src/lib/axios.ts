import axios from "axios";

const axiosInstance = axios.create({
    baseURL:'http://localhost:8000/api',
   withCredentials:true,
   withXSRFToken : true,
   


});
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

export default axiosInstance;
