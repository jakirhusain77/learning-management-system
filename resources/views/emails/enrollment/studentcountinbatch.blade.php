                                            @include('emails.includes.header')


                                            <tr>
                                                <td>
                                                    <table width="100%" bgcolor="#F8F8F8" border="0" cellspacing="0" cellpadding="0">
                                                        <tbody>
                                                            <tr>
                                                                <td width="50" class="em_hide">&nbsp;</td>
                                                                <td valign="top" class="em_side_space">
                                                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                                                        <tbody>
                                                                            <tr>
                                                                                <td height="45" style="line-height:1px;font-size:1px;">&nbsp;</td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td class="em_dark_grey_txt" style="font-family:'Poppins', Avenir, Arial, sans-serif; font-size:18px; text-align:left; color:#000000; font-weight:400;">
                                                                                    Hello,
                                                                                    <br /><br />
                                                                                    The number of students in this batch 
                                                                                    <strong style="font-weight:700;">{{ $batchName }}</strong> 
                                                                                    and course 
                                                                                    <strong style="font-weight:700;">{{ $courseName }}</strong> 
                                                                                    is {{ $studentCount }} which is greater than the standard number of 100.
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td height="50" style="line-height:1px;font-size:1px;">&nbsp;</td>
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