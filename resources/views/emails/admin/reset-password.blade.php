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
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:left;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                            You are receiving this email because we received a password
                                                            reset request for your account.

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
                                                        <td>
                                                            <table width="240" border="0"
                                                                   cellspacing="0" cellpadding="0"
                                                                   align="center">
                                                                <tbody>
                                                                <tr>
                                                                    <td valign="middle"
                                                                        bgcolor="#EC1C24"
                                                                        height="50"
                                                                        style="padding-left: 10px;padding-right: 10px;font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;border-radius:0px;color:#ffffff; text-transform:uppercase;font-weight:700;">
                                                                        <a href="{{ $url }}"
                                                                           download
                                                                           style="text-decoration:none;color:#ffffff;display:block;line-height: 50px;">
                                                                            Reset Password
                                                                        </a>
                                                                    </td>
                                                                </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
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
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:left;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                            This password reset link will expire in 60 minutes.

                                                            If you did not request a password reset, no further action
                                                            is required.

                                                            Regards,
                                                            Assignment Portal Team

                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td height="50"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td class="nopad"
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:left;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">


                                                            If you're having trouble clicking the "Reset Password"
                                                            button, copy and paste the URL below into your web browser:
                                                            <a
                                                                href="{{ $url }}">{{ $url }}</a>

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
    - - - - - - - - - - - - - - - - - -
</div>


</body>

</html>
