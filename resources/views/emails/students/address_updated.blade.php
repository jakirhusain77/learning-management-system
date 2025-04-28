                            @include('emails.includes.header')




                            <tr>
                                <td>
                                    <table width="100%" bgcolor="#F8F8F8" border="0" cellspacing="0"
                                           cellpadding="0">
                                        <tbody>
                                        <tr>
                                            <td width="50" class="em_hide">&nbsp;</td>
                                            <td valign="top" class="em_side_space">
                                                <table width="100%" border="0" cellspacing="0"
                                                       cellpadding="0">

                                                    <tbody>
                                                    <tr>
                                                        <td height="45"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td height="45"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td class="em_dark_grey_txt"
                                                            style="font-family:'poppins', Avenir, Arial, sans-serif;font-size:30px;text-align:center;color:#000000;font-weight:700; ">

                                                            Hi,

                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td class="nopad"
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                            We have noticed that name <b>{{ $student->full_name }}</b> with email <b>{{ $student->email }}</b> updated address with following information:

                                                            <br />
                                                            <?php 
                                                                foreach($changedAddress as $updated){
                                                                    if(array_key_exists('address', $updated)){
                                                                        echo "Old Address: " . $updated['address']['old_address'] . "<br>";
                                                                        echo "New Address: " . $updated['address']['new_address'] . "<br>";
                                                                    }

                                                                    if(array_key_exists('state', $updated)){
                                                                        echo "Old state: " . $updated['state']['old_state'] . "<br>";
                                                                        echo "New state: " . $updated['state']['new_state'] . "<br>";
                                                                    }

                                                                    if(array_key_exists('pin_code', $updated)){
                                                                        echo "Old pin code: " . $updated['pin_code']['old_pin_code'] . "<br>";
                                                                        echo "New pin code: " . $updated['pin_code']['new_pin_code'] . "<br>";
                                                                    }

                                                                    if(array_key_exists('city', $updated)){
                                                                        echo "Old city: " . $updated['city']['old_city'] . "<br>";
                                                                        echo "New city: " . $updated['city']['new_city'] . "<br>";
                                                                    }

                                                                    if(array_key_exists('country', $updated)){
                                                                        echo "Old country: " . $updated['country']['old_country'] . "<br>";
                                                                        echo "New country: " . $updated['country']['new_country'] . "<br>";
                                                                    }
                                                                }
                                                            ?>

                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td height="20"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td height="50"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    </tbody>
                                                </table>
                                            </td>

                                            <td width="50" class="em_hide">&nbsp;</td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>

                            
                            @include('emails.includes.footer')


                            </tbody>
                        </table>
                    </td>
                </tr>


                <tr>
                    <td height="10" style="line-height:1px;font-size:1px;">&nbsp;</td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>

<div style="display:none; white-space:nowrap; font:20px courier; color:#ffffff; background-color:#ffffff;">- - - - -
    - - - - - - - - - - - - - - - - - -</div>


</body>

</html>
